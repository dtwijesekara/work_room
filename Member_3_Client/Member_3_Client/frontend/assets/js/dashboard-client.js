// Member 3 - client side: projects, proposals panel and the create / details / matches / accept actions.
async function clientProjectsPanel() {
    const projects=await API.get('my-projects');
    return {summary:['My projects',projects.length], html:panel('My projects',btn('Publish project','create')+table(projects,[['Project','title'],['Budget',r=>money(r.budget)],['Deadline','deadline'],['Status','status']],r=>btn('Details','details',r.project_id)+btn('Find matches','matches',r.project_id)))};
}
function proposalsPanel(role, proposals) {
    return panel('Proposals',table(proposals,[['Project','title'],['Quote',r=>money(r.quote)],['Days','delivery_days'],['Approach','approach'],['Status','status'],...(role==='Client'?[['Freelancer','display_name']]:[])],role==='Client'?r=>r.status==='Submitted'?btn('Accept','accept',r.proposal_id):'—':null));
}
async function details(id) {
    const p=await API.get('project?id='+id);
    show(p.title,`<p>${esc(p.brief)}</p><p><strong>${money(p.budget)}</strong> · ${esc(p.deadline)} · ${esc(p.status)}</p><h3>Required skills</h3><p>${p.skills.map(k=>esc(k.skill_name)).join(', ')}</p><h3>Requirements</h3><ul>${p.requirements.map(r=>`<li>${esc(r.description)}</li>`).join('')}</ul>${p.status==='Open'&&currentUser?.role==='Freelancer'?btn('Submit proposal','propose',id):''}${!currentUser?'<p>Log in as a freelancer to submit a proposal.</p>':''}`);
}
Object.assign(actions, {
    details,
    async create() {
        const [services,skills]=await Promise.all([API.get('services'),API.get('skills')]);
        form('Publish project',field('Title','title','text','maxlength="120"')+area('Brief','brief',1000)+amount('Budget (LKR)','budget')+field('Deadline','deadline','date')+select('Service','service_id',services.map(s=>[s.service_id,s.service_name]))+`<label>Required skills (select one or more)<select name="skill_ids" multiple required size="6">${skills.map(s=>`<option value="${Number(s.skill_id)}">${esc(s.skill_name)}</option>`).join('')}</select></label>`+area('Requirements (one per line, no | character)','requirements',9000),'projects',{},data=>({...data,skill_ids:[...$('#workForm [name=skill_ids]').selectedOptions].map(o=>Number(o.value)),requirements:data.requirements.split('\n').map(s=>s.trim()).filter(Boolean)}));
    },
    async matches(id) {const rows=await API.get('matches?id='+id);show('Skill-based recommendations',table(rows,[['Freelancer','display_name'],['Skills matched',r=>`${r.skills_matched}/${r.skills_required}`],['Hourly rate',r=>r.service_rate_lkr_per_hour==null?'Not listed':money(r.service_rate_lkr_per_hour)],['Rating','avg_rating']]));},
    accept(id) { form('Accept proposal','<p>Other submitted proposals will be rejected.</p>','accept-proposal',{proposal_id:id}); }
});
