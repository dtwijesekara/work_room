// Member 4 - freelancer skills/proposals and the assignment, payment, review and complaint lifecycle.
async function loadWorkData() {
    const [proposals,assignments,payments,reviews,complaints]=await Promise.all(['proposals','assignments','payments','reviews','complaints'].map(route=>API.get(route)));
    return {proposals,assignments,payments,reviews,complaints};
}
async function freelancerSkillsPanel() {
    const skills=await API.get('my-skills');
    return {summary:['Skills listed',skills.length], html:panel('My skills',btn('Add / update skill','skill')+table(skills,[['Skill','skill_name'],['Level','proficiency_level']])+ '<p><a href="#projects">Browse projects to submit proposals</a></p>')};
}
function assignmentsPanel(role, assignments) {
    return panel('Assignments',table(assignments,[['Project','title'],['Freelancer','display_name'],['Status','status'],['Quote',r=>money(r.quote)],['Balance',r=>money(r.balance_lkr)]],r=> (role==='Client'&&!r.completed_on?btn('Complete','complete',r.assignment_id):'')+(role==='Client'&&Number(r.balance_lkr)>0?btn('Record demo payment','payment',r.assignment_id):'')+(r.completed_on?btn('Review','review',r.assignment_id):'')+btn('Complaint','complaint',r.assignment_id)));
}
function paymentsPanel(payments) {
    return panel('Payment history — simulation only',table(payments,[['Project','title'],['Amount',r=>money(r.amount)],['Fee',r=>money(r.fee)],['Status','status'],['Date','recorded_on']]));
}
function reviewsPanel(reviews) {
    return panel('Reviews',table(reviews,[['Project','title'],['Direction','direction'],['Rating','rating'],['Comment','comment']]));
}
function complaintsPanel(complaints) {
    return panel('Complaints',table(complaints,[['Project','title'],['Details','details'],['Status','status']]));
}
Object.assign(actions, {
    propose(id) { form('Submit proposal',amount('Quote (LKR)','quote')+field('Delivery days','delivery_days','number','min="1" max="65535"')+area('Approach','approach',600),'proposals',{project_id:id}); },
    async skill() {const skills=await API.get('skills');form('Add or update skill',select('Skill','skill_id',skills.map(s=>[s.skill_id,s.skill_name]))+select('Proficiency','proficiency_level',['Beginner','Intermediate','Advanced','Expert'].map(x=>[x,x])),'my-skills');},
    complete(id) { form('Confirm work completion','<p>Confirm only when the agreed work has been delivered.</p>','complete-assignment',{assignment_id:id}); },
    payment(id) { form('Record simulated payment','<p>No real money is transferred. This is a coursework demonstration.</p>'+amount('Amount (LKR)','amount')+select('Payment method','method',['Bank Transfer','Credit Card','Debit Card','Online Wallet'].map(x=>[x,x])),'payments',{assignment_id:id}); },
    review(id) { form('Review assignment',select('Rating','rating',[1,2,3,4,5].map(x=>[x,x]))+area('Comment','comment',400),'reviews',{assignment_id:id}); },
    complaint(id) { form('Raise complaint',area('Details','details',500),'complaints',{assignment_id:id}); }
});
