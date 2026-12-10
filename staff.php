<?php
// Member 5 - staff administration, catalogue and report routes
// Included by backend/api/index.php inside its try block: $pdo, $input, $method and $resource are in scope.

if ($resource === 'handle-complaint' && $method === 'POST') {
    $u=needRole('Administrator');csrfCheck();
    $id=idValue($input['complaint_id']??null,'complaint_id');
    $status=$input['status']??'';
    if(!in_array($status,['Open','Under review','Resolved','Rejected'],true)) respond(false,'Invalid status.',null,null,422);
    $s=$pdo->prepare("CALL sp_handle_complaint(?,?,?)");$s->execute([$id,$u['staff_id'],$status]);do{$s->fetchAll();}while($s->nextRowset());$s->closeCursor();
    respond(true,'Complaint updated.');
}

if ($resource === 'skills' && $method === 'POST') {
    needRole('Administrator');csrfCheck();
    $s=$pdo->prepare("INSERT INTO ai_skill(skill_name) VALUES(?)");$s->execute([cleanText($input['skill_name']??'',60,'skill_name')]);
    respond(true,'Skill added.',['skill_id'=>$pdo->lastInsertId()],null,201);
}

if ($resource === 'services' && $method === 'POST') {
    needRole('Administrator');csrfCheck();
    $s=$pdo->prepare("INSERT INTO ai_service(service_name,description) VALUES(?,?)");
    $s->execute([cleanText($input['service_name']??'',80,'service_name'),substr(trim($input['description']??''),0,300)]);
    respond(true,'Service added.',['service_id'=>$pdo->lastInsertId()],null,201);
}

if ($resource === 'reports' && $method === 'GET') {
    $u=needRole(['Manager','Administrator']);
    $data=[
        'projects'=>getOne($pdo,"SELECT COUNT(*) total, SUM(status='Open') open_count, SUM(status='In progress') active_count, SUM(status='Completed') completed_count FROM project"),
        'freelancers'=>getOne($pdo,"SELECT COUNT(*) total FROM freelancer"),
        'clients'=>getOne($pdo,"SELECT COUNT(*) total FROM client"),
        'payments'=>getOne($pdo,"SELECT COALESCE(SUM(amount),0) gross,COALESCE(SUM(fee),0) platform_revenue FROM payment WHERE status='Successful'"),
        'monthly_revenue'=>getAll($pdo,"SELECT * FROM vw_monthly_revenue ORDER BY revenue_month")
    ];
    respond(true,'Platform reports.',$data);
}

if ($resource === 'admin-data' && $method === 'GET') {
    needRole('Administrator');
    respond(true,'Administration data.',[
        'freelancers'=>getAll($pdo,"SELECT freelancer_id,display_name,email,account_status FROM freelancer ORDER BY display_name"),
        'clients'=>getAll($pdo,"SELECT client_id,email,client_type,account_status FROM client ORDER BY email"),
        'complaints'=>getAll($pdo,"SELECT complaint_id,assignment_id,staff_id,raised_by_role,details,status FROM complaint ORDER BY opened_on DESC")
    ]);
}

if ($resource === 'account-status' && $method === 'PUT') {
    needRole('Administrator');csrfCheck();
    $kind=$input['kind']??''; $id=idValue($input['id']??null,'id'); $status=$input['status']??'';
    if(!in_array($status,['Active','Suspended','Closed'],true)) respond(false,'Invalid account status.',null,null,422);
    if($kind==='freelancer') $s=$pdo->prepare("UPDATE freelancer SET account_status=? WHERE freelancer_id=?");
    elseif($kind==='client') $s=$pdo->prepare("UPDATE client SET account_status=? WHERE client_id=?");
    else respond(false,'Invalid account type.',null,null,422);
    $s->execute([$status,$id]); respond(true,'Account status updated.');
}
