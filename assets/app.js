document.querySelector('.menu-toggle')?.addEventListener('click',()=>document.querySelector('.main-nav')?.classList.toggle('open'));
const search=document.querySelector('#race-search'), filter=document.querySelector('#race-filter');
function filterRaces(){const q=(search?.value||'').toLowerCase(),mode=filter?.value||'all';document.querySelectorAll('.race-card').forEach(c=>{c.hidden=!(c.dataset.search.includes(q)&&(mode!=='sprint'||c.dataset.sprint==='1'));});}
search?.addEventListener('input',filterRaces);filter?.addEventListener('change',filterRaces);
document.querySelectorAll('[data-confirm]').forEach(el=>el.addEventListener('click',e=>{if(!confirm(el.dataset.confirm||'Weet je het zeker?'))e.preventDefault();}));
function validateUnique(selects){const values=[...selects].map(s=>s.value).filter(v=>/^\d+$/.test(v));const dup=values.find((v,i)=>values.indexOf(v)!==i);selects.forEach(s=>s.setCustomValidity(dup&&s.value===dup?'Deze positie is al gekozen.':''));}
document.querySelectorAll('[data-unique-group]').forEach(group=>{const sels=group.querySelectorAll('select');sels.forEach(s=>s.addEventListener('change',()=>validateUnique(sels)));});