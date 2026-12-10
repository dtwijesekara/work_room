<?php
// Member 3 - client project and proposal routes
// Included by backend/api/index.php inside its try block: $pdo, $input, $method and $resource are in scope.

if ($resource === 'projects' && $method === 'POST') {
    $u=needRole('Client'); csrfCheck();
    $clientId=(int)$u['client_id'];
    $skills=$input['skill_ids']??[]; $reqs=$input['requirements']??[];
    if (!is_array($skills)||!count($skills)||!is_array($reqs)||!count($reqs)) respond(false,'Add at least one skill and one requirement.',null,['requirements'=>'Both lists are required'],422);
    if(count($skills)>30 || count($reqs)>30) respond(false,'Maximum 30 skills and requirements.',null,null,422);
    $skillString=implode(',',array_unique(array_map(fn($x)=>idValue($x,'skill_ids'),$skills)));
     $reqString=implode('|',array_map(fn($x)=>cleanText($x,300,'requirements'),$reqs));
    foreach($reqs as $req) if(strpos($req,'|')!==false) respond(false,'Requirements cannot contain the pipe character.',null,null,422);
    if(strlen($skillString)>255) respond(false,'Too many skill IDs.',null,null,422);
    $deadline=$input['deadline']??'';
    $date=is_string($deadline)?DateTime::createFromFormat('!Y-m-d',$deadline):false;
    if (!$date || $date->format('Y-m-d')!==$deadline || $deadline<=date('Y-m-d')) respond(false,'Choose a future deadline.',null,null,422);
    $newId=runOut($pdo,"CALL sp_register_project(?,?,?,?,?,?,?, ?,@new_id)",[
        1=>$clientId,2=>idValue($input['service_id']??null,'service_id'),
        3=>cleanText($input['title']??'',120,'title'),
        4=>cleanText($input['brief']??'',1000,'brief'),
        5=>moneyValue($input['budget']??0),6=>$deadline,
        7=>$skillString,8=>$reqString
    ],'@new_id');
    respond(true,'Project published.',['project_id'=>$newId],null,201);
}

if ($resource === 'proposals' && $method === 'GET') {
    $u=needLogin();
    if ($u['role']==='Freelancer') $rows=getAll($pdo,"SELECT pr.*,p.title,p.status project_status FROM proposal pr JOIN project p ON p.project_id=pr.project_id WHERE pr.freelancer_id=? ORDER BY pr.submitted_on DESC",[$u['freelancer_id']]);
    elseif ($u['role']==='Client') $rows=getAll($pdo,"SELECT pr.*,p.title,f.display_name FROM proposal pr JOIN project p ON p.project_id=pr.project_id JOIN freelancer f ON f.freelancer_id=pr.freelancer_id WHERE p.client_id=? ORDER BY pr.submitted_on DESC",[$u['client_id']]);
    else $rows=getAll($pdo,"SELECT pr.*,p.title,f.display_name FROM proposal pr JOIN project p ON p.project_id=pr.project_id JOIN freelancer f ON f.freelancer_id=pr.freelancer_id ORDER BY pr.submitted_on DESC");
    respond(true,'Proposals.',$rows);
}

if ($resource === 'accept-proposal' && $method === 'POST') {
    $u=needRole('Client'); csrfCheck();
    $id=idValue($input['proposal_id']??null,'proposal_id');
    $s=$pdo->prepare("CALL sp_accept_proposal(?,?)"); $s->execute([(int)$u['client_id'],$id]);
    do {$s->fetchAll();} while($s->nextRowset()); $s->closeCursor();
    respond(true,'Proposal accepted. An assignment has been created.');
}

if ($resource === 'my-projects' && $method === 'GET') {
    $u=needRole('Client');
    respond(true,'Your projects.',getAll($pdo,"SELECT project_id,title,budget,deadline,status FROM project WHERE client_id=? ORDER BY project_id DESC",[$u['client_id']]));
}

if ($resource === 'matches' && $method === 'GET') {
    $u=needRole('Client');
    $id=idValue($_GET['id']??null,'id');
    if(!getOne($pdo,'SELECT project_id FROM project WHERE project_id=? AND client_id=?',[$id,$u['client_id']])) respond(false,'Project not found.',null,null,404);
    $s=$pdo->prepare('CALL sp_find_freelancers_for_project(?)');
    $s->execute([$id]); $rows=$s->fetchAll(); $s->closeCursor();
    respond(true,'Skill-based matches.',$rows);
}
