<?php
// Member 1 - public marketplace routes (no login needed)
// Included by backend/api/index.php inside its try block: $pdo, $input, $method and $resource are in scope.

if ($resource === 'services' && $method === 'GET')
    respond(true,'AI services.',getAll($pdo,"SELECT service_id,service_name,description FROM ai_service ORDER BY service_name"));

if ($resource === 'skills' && $method === 'GET')
    respond(true,'AI skills.',getAll($pdo,"SELECT skill_id,skill_name FROM ai_skill ORDER BY skill_name"));

if ($resource === 'projects' && $method === 'GET') {
    $status='Open'; $search='%'.($_GET['q']??'').'%';
    $rows=getAll($pdo,"SELECT p.project_id,p.title,p.brief,p.budget,p.deadline,p.status,s.service_name,
        c.client_type,COALESCE(i.full_name,o.registered_name) client_name,
        (SELECT GROUP_CONCAT(k.skill_name ORDER BY k.skill_name SEPARATOR ', ')
         FROM project_skill ps JOIN ai_skill k ON k.skill_id=ps.skill_id WHERE ps.project_id=p.project_id) required_skills
        FROM project p JOIN ai_service s ON s.service_id=p.service_id JOIN client c ON c.client_id=p.client_id
        LEFT JOIN individual_client i ON i.client_id=c.client_id LEFT JOIN organization_client o ON o.client_id=c.client_id
        WHERE p.status='Open' AND (p.title LIKE ? OR p.brief LIKE ? OR EXISTS (SELECT 1 FROM project_skill ps JOIN ai_skill k ON k.skill_id=ps.skill_id WHERE ps.project_id=p.project_id AND k.skill_name LIKE ?)) ORDER BY p.published_on DESC",
        [$search,$search,$search]);
    respond(true,'Projects retrieved.',$rows);
}

if ($resource === 'project' && $method === 'GET') {
    $id=idValue($_GET['id']??null,'id');
    $project=getOne($pdo,"SELECT p.*,s.service_name,c.client_id,COALESCE(i.full_name,o.registered_name) client_name
        FROM project p JOIN ai_service s ON s.service_id=p.service_id JOIN client c ON c.client_id=p.client_id
        LEFT JOIN individual_client i ON i.client_id=c.client_id LEFT JOIN organization_client o ON o.client_id=c.client_id WHERE p.project_id=?",[$id]);
    if (!$project) respond(false,'Project not found.',null,null,404);
    if ($project['status'] !== 'Open') {
        $u=needLogin();
        if ($u['role']==='Client' && $u['client_id']!=$project['client_id']) respond(false,'Project not found.',null,null,404);
        if ($u['role']==='Freelancer' && !getOne($pdo,'SELECT proposal_id FROM proposal WHERE project_id=? AND freelancer_id=?',[$id,$u['freelancer_id']])) respond(false,'Project not found.',null,null,404);
    }
    $project['skills']=getAll($pdo,"SELECT k.skill_id,k.skill_name FROM project_skill ps JOIN ai_skill k ON k.skill_id=ps.skill_id WHERE ps.project_id=?",[$id]);
    $project['requirements']=getAll($pdo,"SELECT item_no,description FROM requirement WHERE project_id=? ORDER BY item_no",[$id]);
    respond(true,'Project details.',$project);
}

if ($resource === 'freelancers' && $method === 'GET') {
    $q='%'.($_GET['q']??'').'%';
    respond(true,'Freelancers.',getAll($pdo,"SELECT f.freelancer_id,f.display_name,f.bio,f.account_status,fn_freelancer_avg_rating(f.freelancer_id) avg_rating,
        GROUP_CONCAT(DISTINCT sk.skill_name ORDER BY sk.skill_name SEPARATOR ', ') skills
        FROM freelancer f LEFT JOIN freelancer_skill fs ON fs.freelancer_id=f.freelancer_id LEFT JOIN ai_skill sk ON sk.skill_id=fs.skill_id
        WHERE f.account_status='Active' AND (f.display_name LIKE ? OR f.bio LIKE ? OR EXISTS (SELECT 1 FROM freelancer_skill fs2 JOIN ai_skill sk2 ON sk2.skill_id=fs2.skill_id WHERE fs2.freelancer_id=f.freelancer_id AND sk2.skill_name LIKE ?)) GROUP BY f.freelancer_id ORDER BY avg_rating DESC,f.display_name",[$q,$q,$q]));
}
