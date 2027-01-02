const provider=form.elements.provider,model=form.elements.model,file=form.elements.attachment;
const picker=$('#picker');
function choices(ids){
 if(!picker)return;
 const names=[...new Set([provider.selectedOptions[0].dataset.model,...ids])];
 picker.replaceChildren(...names.map(id=>new Option(id+(provider.value==='OpenRouter' && (id.endsWith(':free')||id==='openrouter/free')?' · Free':''),id)), new Option('Custom model…',''));
 picker.value=names.includes(model.value)?model.value:'';
 model.hidden=!!picker.value;
 picker.onchange=()=>{
   model.hidden=!!picker.value;
   model.value=picker.value;
   if(!picker.value)model.focus();
   hint();
 };
}
function hint(){
 if(!provider || provider.value==='Ollama')return;
 const name=provider.value;
 const free=name==='OpenRouter' && (model.value.endsWith(':free')||model.value==='openrouter/free');
 $('#hint').textContent=(provider.selectedOptions[0].dataset.ready==='0'?'Add a key in API keys. ':'')+'Messages and files go to '+name+'. '+(free?'Free route · usage limits apply.':'May incur charges.');
}
if(model)model.oninput=hint;
async function describe(reset){
 const option=provider?.selectedOptions[0];
 const name=provider?.value ?? @json($active);
 if(reset && option) model.value=option.dataset.model;
 if(model)choices(JSON.parse($('#catalog').textContent)[name]||[]);
 if(name!=='Ollama'){
   hint();
   return;
 }
 $('#hint').textContent='Connecting to Ollama on this computer…';
 const models=await fetch('/ollama/models').then(r=>r.json()).catch(()=>[]);
 if(provider && provider.value!=='Ollama')return;
 $('#hint').textContent=Array.isArray(models)&&models.length?'Ollama connected · Use a locally installed model for offline chat.':'Start Ollama and run ollama pull llama3.2 to install a model.';
 if(model && Array.isArray(models)){

   if(models.length && !models.includes(model.value) && (reset || model.value===option.dataset.model))model.value=models[0];
   choices(models);
 }
}
if(provider)provider.onchange=()=>describe(true);
describe(false);
file.onchange=()=>{
 const f=file.files[0];
 $('#filename').textContent=f?f.name+' · Saved with this chat · ':'';
 if(!f)return;
 const remove=document.createElement('button');remove.type='button';remove.textContent='Remove';
 remove.onclick=()=>{file.value='';file.onchange()};$('#filename').append(remove);
};
window.addEventListener('pageshow',()=>{box.readOnly=false;form.querySelector('button').disabled=false;$('#status').textContent=''});
