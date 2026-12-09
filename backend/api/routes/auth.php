<?php
// Member 2 - authentication, session and profile routes
// Included by backend/api/index.php inside its try block: $pdo, $input, $method and $resource are in scope.

if ($method === 'GET' && $resource === 'health') {
    $db = $pdo->query('SELECT DATABASE() AS database_name, VERSION() AS mysql_version')->fetch();
    respond(true, 'Backend and database connection are working.', ['php_version'=>PHP_VERSION, 'database'=>$db]);
}

if ($method === 'GET' && $resource === 'csrf') {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    respond(true, 'Security token ready.', ['csrf'=>$_SESSION['csrf']]);
}

if ($resource === 'register' && $method === 'POST') {
    csrfCheck();
    $type = $input['type'] ?? '';
    $email = filter_var($input['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $phone = cleanText($input['phone'] ?? '',20,'phone');
    $password = $input['password'] ?? '';
    if (!$email || strlen($password)<8) respond(false,'Check registration details.',null,['email'=>'Valid email required','password'=>'Use at least 8 characters'],422);
    if (!in_array($input['role'] ?? '', ['Client','Freelancer'], true)) respond(false,'Invalid account role.',null,null,422);
    if (($input['role'] ?? '') === 'Freelancer') {
        $name=cleanText($input['name']??'',60,'name');
        $pdo->beginTransaction();
        $s=$pdo->prepare("INSERT INTO freelancer(display_name,email,phone,bio) VALUES(?,?,?,?)");
        $s->execute([$name,$email,$phone,substr(trim($input['bio']??''),0,500)]);
        $id=(int)$pdo->lastInsertId(); $role='Freelancer'; $link='freelancer_id';
    } else {
        if (!in_array($type,['Individual','Organization'],true)) respond(false,'Select a client type.',null,['type'=>'Invalid client type'],422);
        $name=cleanText($input['name']??'',120,'name');
        $contact=$type==='Organization' ? cleanText($input['contact_name']??'',100,'contact_name') : null;
        if ($type==='Individual') $name=cleanText($name,100,'name');
        $pdo->beginTransaction();
        $s=$pdo->prepare("INSERT INTO client(email,phone,client_type) VALUES(?,?,?)");
        $s->execute([$email,$phone,$type]);
        $id=(int)$pdo->lastInsertId();
        if ($type==='Individual') {
            $s=$pdo->prepare("INSERT INTO individual_client(client_id,full_name) VALUES(?,?)");
            $s->execute([$id,$name]);
        } else {
            $s=$pdo->prepare("INSERT INTO organization_client(client_id,registered_name,contact_name) VALUES(?,?,?)");
            $s->execute([$id,$name,$contact]);
        }
        $role='Client'; $link='client_id';
    }
    $hash=password_hash($password,PASSWORD_DEFAULT);
    $s=$pdo->prepare("INSERT INTO auth_account(email,password_hash,user_role,$link) VALUES(?,?,?,?)");
    $s->execute([$email,$hash,$role,$id]);
    $pdo->commit();
    respond(true,'Account created. You can now log in.',['role'=>$role],null,201);
}

if ($resource === 'login' && $method === 'POST') {
    csrfCheck();
    $email=filter_var($input['email']??'',FILTER_VALIDATE_EMAIL);
    $s=$pdo->prepare("SELECT auth_id,email,password_hash,user_role AS role,freelancer_id,client_id,staff_id FROM auth_account WHERE email=?");
    $s->execute([$email ?: '']); $account=$s->fetch();
    if (!$account || !password_verify($input['password']??'', $account['password_hash']))
        respond(false,'Email or password is incorrect.',null,['login'=>'Invalid credentials'],401);
    if (!activeAccount($pdo, $account)) respond(false,'Account is not active.',null,null,403);
    session_regenerate_id(true);
    unset($account['password_hash']);
    $_SESSION['user']=$account;
    $_SESSION['csrf']=bin2hex(random_bytes(32));
    respond(true,'Logged in.',['user'=>$account,'csrf'=>$_SESSION['csrf']]);
}

if ($resource === 'logout' && $method === 'POST') {
    csrfCheck(); $_SESSION=[]; session_destroy(); respond(true,'Logged out.');
}

if ($resource === 'me' && $method === 'GET') {
    $u=needLogin(); respond(true,'Current account.',['user'=>$u,'csrf'=>$_SESSION['csrf']??null]);
}

if ($resource === 'profile' && $method === 'GET') {
    $u=needLogin();
    if($u['role']==='Freelancer') $row=getOne($pdo,"SELECT * FROM freelancer WHERE freelancer_id=?",[$u['freelancer_id']]);
    elseif($u['role']==='Client') $row=getOne($pdo,"SELECT c.*,i.full_name,o.registered_name,o.contact_name FROM client c LEFT JOIN individual_client i ON i.client_id=c.client_id LEFT JOIN organization_client o ON o.client_id=c.client_id WHERE c.client_id=?",[$u['client_id']]);
    else $row=getOne($pdo,"SELECT staff_id,name,email,staff_role FROM staff_member WHERE staff_id=?",[$u['staff_id']]);
    respond(true,'Profile.',$row);
}
