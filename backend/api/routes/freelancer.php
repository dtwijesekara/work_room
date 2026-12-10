<?php
// Member 4 - freelancer and assignment lifecycle routes
// Included by backend/api/index.php inside its try block: $pdo, $input, $method and $resource are in scope.

if ($resource === 'proposals' && $method === 'POST') {
    $u=needRole('Freelancer'); csrfCheck();
    $pid=idValue($input['project_id']??null,'project_id');
    $id=runOut($pdo,"CALL sp_submit_proposal(?,?,?,?,?,@new_id)",[
        1=>$pid,2=>(int)$u['freelancer_id'],3=>moneyValue($input['quote']??0),
        4=>idValue($input['delivery_days']??null,'delivery_days'),
        5=>cleanText($input['approach']??'',600,'approach')
    ],'@new_id');
    respond(true,'Proposal submitted.',['proposal_id'=>$id],null,201);
}

if ($resource === 'assignments' && $method === 'GET') {
    $u=needLogin();
    $sql="SELECT a.assignment_id,a.accepted_on,a.completed_on,pj.project_id,pj.title,pj.status,pr.quote,pr.freelancer_id,f.display_name,
          fn_assignment_balance(a.assignment_id) balance_lkr
          FROM assignment a JOIN proposal pr ON pr.proposal_id=a.proposal_id JOIN project pj ON pj.project_id=pr.project_id
          JOIN freelancer f ON f.freelancer_id=pr.freelancer_id";
    if($u['role']==='Client') {$sql.=" WHERE pj.client_id=?";$rows=getAll($pdo,$sql,[$u['client_id']]);}
    elseif($u['role']==='Freelancer') {$sql.=" WHERE pr.freelancer_id=?";$rows=getAll($pdo,$sql,[$u['freelancer_id']]);}
    else $rows=getAll($pdo,$sql);
    respond(true,'Assignments.',$rows);
}

if ($resource === 'complete-assignment' && $method === 'POST') {
    $u=needRole('Client'); csrfCheck();
    $id=idValue($input['assignment_id']??null,'assignment_id');
    $row=getOne($pdo,"SELECT a.assignment_id,pj.client_id,pr.freelancer_id FROM assignment a JOIN proposal pr ON pr.proposal_id=a.proposal_id JOIN project pj ON pj.project_id=pr.project_id WHERE a.assignment_id=?",[$id]);
    if(!$row || ($u['role']==='Client' && $row['client_id']!=$u['client_id']) || ($u['role']==='Freelancer' && $row['freelancer_id']!=$u['freelancer_id'])) respond(false,'Assignment not found or not yours.',null,null,403);
    $s=$pdo->prepare("CALL sp_complete_assignment(?)");$s->execute([$id]);do{$s->fetchAll();}while($s->nextRowset());$s->closeCursor();
    respond(true,'Assignment completed.');
}

if ($resource === 'payments' && $method === 'GET') {
    $u=needLogin();
    $sql="SELECT py.*,a.assignment_id,pj.title,pr.quote FROM payment py JOIN assignment a ON a.assignment_id=py.assignment_id JOIN proposal pr ON pr.proposal_id=a.proposal_id JOIN project pj ON pj.project_id=pr.project_id";
    if($u['role']==='Client') {$sql.=" WHERE pj.client_id=?";$rows=getAll($pdo,$sql,[$u['client_id']]);}
    elseif($u['role']==='Freelancer') {$sql.=" WHERE pr.freelancer_id=?";$rows=getAll($pdo,$sql,[$u['freelancer_id']]);}
    else $rows=getAll($pdo,$sql);
    respond(true,'Payments.',$rows);
}

if ($resource === 'payments' && $method === 'POST') {
    $u=needRole('Client');csrfCheck();
    $aid=idValue($input['assignment_id']??null,'assignment_id');
    $owner=getOne($pdo,"SELECT pj.client_id FROM assignment a JOIN proposal pr ON pr.proposal_id=a.proposal_id JOIN project pj ON pj.project_id=pr.project_id WHERE a.assignment_id=?",[$aid]);
    if(!$owner || $owner['client_id']!=$u['client_id']) respond(false,'Assignment not found.',null,null,403);
    $methods=['Bank Transfer','Credit Card','Debit Card','Online Wallet'];
    if(!in_array($input['method']??'', $methods,true)) respond(false,'Invalid payment method.',null,['method'=>'Choose a listed method'],422);
    $id=runOut($pdo,"CALL sp_record_payment(?,?,?,'Successful',@new_id)",[
        1=>$aid,2=>moneyValue($input['amount']??0),3=>$input['method']
    ],'@new_id');
    respond(true,'Payment recorded.',['payment_id'=>$id],null,201);
}

if ($resource === 'reviews' && $method === 'GET') {
    $u=needLogin();
    $sql="SELECT r.*,pj.title FROM review r JOIN assignment a ON a.assignment_id=r.assignment_id JOIN proposal pr ON pr.proposal_id=a.proposal_id JOIN project pj ON pj.project_id=pr.project_id";
    if($u['role']==='Client') {$sql.=" WHERE pj.client_id=?";$rows=getAll($pdo,$sql,[$u['client_id']]);}
    elseif($u['role']==='Freelancer') {$sql.=" WHERE pr.freelancer_id=?";$rows=getAll($pdo,$sql,[$u['freelancer_id']]);}
    else $rows=getAll($pdo,$sql);
    respond(true,'Reviews.',$rows);
}

if ($resource === 'reviews' && $method === 'POST') {
    $u=needRole(['Client','Freelancer']);csrfCheck();
    $aid=idValue($input['assignment_id']??null,'assignment_id');
    $assignment=getOne($pdo,"SELECT a.assignment_id,pj.client_id,pr.freelancer_id FROM assignment a JOIN proposal pr ON pr.proposal_id=a.proposal_id JOIN project pj ON pj.project_id=pr.project_id WHERE a.assignment_id=? AND a.completed_on IS NOT NULL",[$aid]);
    if(!$assignment || ($u['role']==='Client' && $assignment['client_id']!=$u['client_id']) || ($u['role']==='Freelancer' && $assignment['freelancer_id']!=$u['freelancer_id'])) respond(false,'Completed assignment not found.',null,null,403);
    $direction=$u['role']==='Client'?'Client to Freelancer':'Freelancer to Client';
    $rating=(int)($input['rating']??0);
    if($rating<1||$rating>5) respond(false,'Rating must be from 1 to 5.',null,['rating'=>'Use 1 to 5'],422);
    $s=$pdo->prepare("INSERT INTO review(assignment_id,direction,rating,comment) VALUES(?,?,?,?)");
    $s->execute([$aid,$direction,$rating,substr(trim($input['comment']??''),0,400)]);
    respond(true,'Review added.',null,null,201);
}

if ($resource === 'complaints' && $method === 'GET') {
    $u=needLogin();
    $sql="SELECT c.*,pj.title FROM complaint c JOIN assignment a ON a.assignment_id=c.assignment_id JOIN proposal pr ON pr.proposal_id=a.proposal_id JOIN project pj ON pj.project_id=pr.project_id";
    if($u['role']==='Client') {$sql.=" WHERE pj.client_id=?";$rows=getAll($pdo,$sql,[$u['client_id']]);}
    elseif($u['role']==='Freelancer') {$sql.=" WHERE pr.freelancer_id=?";$rows=getAll($pdo,$sql,[$u['freelancer_id']]);}
    else $rows=getAll($pdo,$sql);
    respond(true,'Complaints.',$rows);
}

if ($resource === 'complaints' && $method === 'POST') {
    $u=needRole(['Client','Freelancer']);csrfCheck();
    $aid=idValue($input['assignment_id']??null,'assignment_id');
    $row=getOne($pdo,"SELECT pj.client_id,pr.freelancer_id FROM assignment a JOIN proposal pr ON pr.proposal_id=a.proposal_id JOIN project pj ON pj.project_id=pr.project_id WHERE a.assignment_id=?",[$aid]);
    if(!$row || ($u['role']==='Client'&&$row['client_id']!=$u['client_id']) || ($u['role']==='Freelancer'&&$row['freelancer_id']!=$u['freelancer_id'])) respond(false,'Assignment not found.',null,null,403);
    $s=$pdo->prepare("INSERT INTO complaint(assignment_id,raised_by_role,details) VALUES(?,?,?)");
    $s->execute([$aid,$u['role'],cleanText($input['details']??'',500,'details')]);
    respond(true,'Complaint submitted.',null,null,201);
}

if ($resource === 'my-skills' && $method === 'GET') {
    $u=needRole('Freelancer');
    respond(true,'Your skills.',getAll($pdo,'SELECT fs.skill_id,k.skill_name,fs.proficiency_level FROM freelancer_skill fs JOIN ai_skill k ON k.skill_id=fs.skill_id WHERE freelancer_id=?',[$u['freelancer_id']]));
}

if ($resource === 'my-skills' && $method === 'POST') {
    $u=needRole('Freelancer'); csrfCheck();
    $id=idValue($input['skill_id']??null,'skill_id');
    $level=$input['proficiency_level']??'';
    if (!in_array($level,['Beginner','Intermediate','Advanced','Expert'],true)) respond(false,'Invalid proficiency level.',null,null,422);
    $s=$pdo->prepare('INSERT INTO freelancer_skill(freelancer_id,skill_id,proficiency_level) VALUES(?,?,?) ON DUPLICATE KEY UPDATE proficiency_level=VALUES(proficiency_level)');
    $s->execute([$u['freelancer_id'],$id,$level]);
    respond(true,'Skill saved.');
}
