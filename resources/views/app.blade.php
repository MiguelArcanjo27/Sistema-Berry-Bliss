<!doctype html><html lang="pt-BR"><head>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf" content="{{ csrf_token() }}"><title>Gestão Total | Berry Bliss</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Outfit:wght@700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com/3.4.17"></script><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
@verbatim
<style type="text/tailwindcss">
body{@apply bg-[#FFF8DC] text-[#2A1233];font-family:'DM Sans',sans-serif} h1{font-family:Outfit;@apply text-3xl mb-5} h2{font-family:Outfit;@apply text-xl mb-2}
input,select{@apply border border-[#e6d8ea] rounded-lg px-3 py-2 bg-white w-full} button{@apply bg-[#5C146B] text-white font-bold rounded-xl px-4 py-2}
.card{@apply bg-[#FDFBF5] border border-[#eadfee] rounded-2xl p-5 mb-5 overflow-x-auto} td,th{@apply p-2 border-b text-left}
</style></head><body><nav id="nav" class="flex flex-wrap gap-5 px-5 py-4 border-b"></nav><main id="m" class="max-w-6xl mx-auto p-5"></main>
<script>
let token=document.querySelector('meta[name=csrf]').content,perfil=sessionStorage.perfil,car={},tela;
const $=i=>document.getElementById(i),e=v=>String(v??'').replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';'),R=v=>(+v).toLocaleString('pt-BR',{style:'currency',currency:'BRL'});
async function api(u,body,method){const r=await fetch('/api/'+u,{method:method||(body?'POST':'GET'),headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token},body:body&&JSON.stringify(body)});
 const d=await r.json().catch(()=>({}));if(r.status===401){login();throw 0}if(r.status===419){location.reload();throw 0}if(!r.ok){alert(d.message||'Erro no servidor.');throw 0}return d}
const tab=(t,cab,l)=>`<div class="card"><h2>${t}</h2><table class="w-full text-sm"><tr>${cab.map(c=>`<th>${c}`).join('')}</tr>${l.map(x=>`<tr>${x.map(c=>`<td>${c}`).join('')}</tr>`).join('')||'<tr><td>Nada por aqui ainda.'}</table></div>`;
const form=id=>Object.fromEntries(new FormData($(id)));
function login(){$('nav').innerHTML='';$('m').innerHTML=`<form id="f" class="card max-w-sm mx-auto mt-16 space-y-3"><h1>Entrar</h1><p class="text-sm">Na primeira instalação, solicite ao responsável a criação do administrador pelo comando app:create-admin.</p><input name="email" type="email" placeholder="E-mail" required><input name="password" type="password" minlength="8" placeholder="Senha" required><button>Entrar</button></form>`;
 $('f').onsubmit=async ev=>{ev.preventDefault();const d=await api('login',form('f'));token=d.token;perfil=sessionStorage.perfil=d.perfil;menu();painel()}}
function menu(){const l=[['Dashboard','painel()'],['PDV','pdv()'],['Caixa','caixa()'],['Clientes',"cadastro('clientes')"]];
 if(perfil==='admin')l.push(['Produtos',"cadastro('produtos')"],['Fornecedores',"cadastro('fornecedores')"],['Usuários',"cadastro('users')"],['Relatórios','painel(true)']);
 l.push(['Sair','sair()']);$('nav').innerHTML='<b>Açaí Berry Bliss</b>'+l.map(([n,f])=>`<a href="#" onclick="${f};return false">${n}</a>`).join('')}
async function sair(){await api('sair',{});location.reload()}
let graficos=[];
async function painel(rel,de,ate){tela=rel?'rel':'painel';const hoje=new Date().toLocaleDateString('en-CA');de=de||hoje.slice(0,8)+'01';ate=ate||hoje;
 const d=await api('painel'+(rel?`?de=${de}&ate=${ate}`:'')),s=d.resumo;
 const cards=[['Vendas',R(s.total)],['Quantidade',s.n],['Ticket médio',R(s.medio)],rel?['Descontos',R(s.descontos)]:['Produtos ativos',d.ativos]];
 $('m').innerHTML=`<h1>${rel?'Relatórios':'Dashboard de hoje'}</h1>`+(rel?`<div class="card flex gap-3"><input type="date" id="de" value="${de}"><input type="date" id="ate" value="${ate}"><button onclick="painel(true,$('de').value,$('ate').value)">Filtrar</button></div>`:'')+
 `<div class="grid grid-cols-2 md:grid-cols-4 gap-4">${cards.map(([n,v])=>`<div class="card">${n}<h2>${v}</h2></div>`).join('')}</div><div class="grid md:grid-cols-2 gap-5"><div class="card"><canvas id="a"></canvas></div><div class="card"><canvas id="b"></canvas></div></div>`+
 (rel?tab('Produtos mais vendidos',['Produto','Qtd','Faturamento'],d.top.map(x=>[e(x.nome),+x.qtd,R(x.faturamento)]))+tab('Movimentações de estoque',['Produto','Tipo','Qtd','Antes → novo','Referência'],d.movimentos.map(x=>[e(x.nome),x.tipo,+x.qtd,`${+x.antes} → ${+x.depois}`,e(x.ref)]))
 :tab('Vendas recentes',['Nº','Pagamento','Total'],d.recentes.map(x=>[x.id,x.forma,R(x.total)]))+tab('Estoque baixo',['Produto','Estoque'],d.baixo.map(x=>[e(x.nome),+x.estoque])));
 graficos.forEach(g=>g.destroy());const C=['#5C146B','#4A7722','#8CC63F','#C45AA0','#E8A33D'];
 graficos=[new Chart($('a'),{type:'line',data:{labels:d.dias.map(x=>x.d),datasets:[{label:'Vendas por dia',data:d.dias.map(x=>x.t),borderColor:C[0],fill:true}]}}),
 new Chart($('b'),{type:rel?'doughnut':'bar',data:{labels:d.grupos.map(x=>x.nome||'sem categoria'),datasets:[{label:rel?'Pagamento':'Categoria',data:d.grupos.map(x=>x.t),backgroundColor:C}]}})]}
async function caixa(){tela='caixa';const d=await api('caixa'),a=d.caixas.find(c=>c.aberto),soma=c=>Object.values(c.totais).reduce((s,v)=>s+ +v,0),esp=c=>+c.abertura+ +(c.totais.dinheiro||0);
 $('m').innerHTML=`<h1>Caixa</h1><form id="f" class="card space-y-3">${a?`<h2>Aberto: ${R(soma(a))} em vendas</h2><p>${Object.entries(a.totais).map(([k,v])=>k+': '+R(v)).join(' | ')}</p><p>Esperado em dinheiro: <b>${R(esp(a))}</b></p><input name="obs" placeholder="Observações">`:'<h2>Caixa fechado</h2>'}<input name="valor" type="number" step="0.01" min="0" placeholder="${a?'Valor real conferido':'Valor inicial'}" required><button>${a?'Fechar':'Abrir'} caixa</button></form>`+
 (perfil==='admin'?tab('Vendas deste caixa',['Nº','Pagamento','Operador','Total','Situação',''],d.vendas.map(v=>[v.id,v.forma,e(v.operador||'-'),R(v.total),v.status,v.status==='concluida'?`<button onclick="cancelar(${v.id})">Cancelar venda</button>`:''])):'')+
 tab('Histórico',['Abertura','Fechamento','Total','Diferença'],d.caixas.filter(c=>!c.aberto).map(c=>[c.aberto_em,c.fechado_em,R(soma(c)),R(c.valor_real-esp(c))]));
 $('f').onsubmit=async ev=>{ev.preventDefault();await api('caixa',{...form('f'),acao:a?'fechar':'abrir'});caixa()}}
async function cancelar(id){if(confirm('Cancelar a venda '+id+'?')){await api(`vendas/${id}/cancelar`,{});caixa()}}
async function pdv(){tela='pdv';const P=(await api('dados/produtos')).filter(p=>+p.ativo);car={};
 $('m').innerHTML=`<h1>Ponto de venda</h1><div class="grid md:grid-cols-2 gap-5"><div><input id="q" placeholder="Nome, código de barras ou SKU"><div id="l" class="grid grid-cols-2 gap-3 mt-3"></div></div><form id="f" class="card space-y-3"><div id="c"></div><h2 id="t"></h2><select name="forma"><option value="dinheiro">Dinheiro</option><option value="credito">Crédito</option><option value="debito">Débito</option><option value="pix">PIX</option></select><input name="desconto" id="ds" type="number" step="0.01" min="0" placeholder="Desconto"><input name="pago" id="pg" type="number" step="0.01" min="0" placeholder="Valor pago"><p id="tr"></p><input name="cliente" placeholder="Cliente"><button>Finalizar venda</button></form></div>`;
 let achados=[];
 const soma=()=>{const t=Object.entries(car).reduce((s,[i,q])=>s+q*P.find(p=>p.id==i).venda,0)-$('ds').value;$('t').textContent='Total: '+R(t);$('tr').textContent=$('pg').value>t?'Troco: '+R($('pg').value-t):''};
 const des=()=>{$('c').innerHTML=Object.entries(car).map(([i,q])=>`<div class="flex gap-2 mb-2"><span class="flex-1">${e(P.find(p=>p.id==i).nome)}</span><input class="!w-24" type="number" step="0.001" min="0" value="${q}" data-id="${i}"></div>`).join('')||'Carrinho vazio. Zere a quantidade para remover um item.';soma()};
 const add=p=>{const n=(car[p.id]||0)+1;if(n>+p.estoque)return alert('Estoque insuficiente.');car[p.id]=n;des()};
 const busca=()=>{const t=$('q').value.toLowerCase();achados=P.filter(p=>`${p.nome} ${p.barcode||''} ${p.sku||''}`.toLowerCase().includes(t));$('l').replaceChildren(...achados.map(p=>{const b=document.createElement('button');b.textContent=`${p.nome} ${R(p.venda)}`;b.onclick=()=>add(p);return b}))};
 $('c').onchange=ev=>{const i=ev.target.dataset.id,n=Math.min(+ev.target.value,+P.find(p=>p.id==i).estoque);if(n>0)car[i]=n;else delete car[i];des()};
 $('q').oninput=busca;$('q').onkeydown=ev=>{if(ev.key==='Enter'&&achados.length===1)add(achados[0])};$('ds').oninput=$('pg').oninput=soma;
 $('f').onsubmit=async ev=>{ev.preventDefault();const f=form('f');const v=await api('vendas',{...f,desconto:f.desconto||0,pago:f.pago||0,itens:car});alert(`Venda ${v.id} registrada. Troco: ${R(v.troco)}`);pdv()};busca();des()}
async function cadastro(n){tela=n;const campos={clientes:'nome cpf_cnpj telefone email endereco',fornecedores:'nome cnpj contato telefone email endereco',produtos:'nome barcode sku categoria unidade custo venda estoque minimo fornecedor_id ativo',users:'name email password perfil'}[n].split(' ');
 const l=await api('dados/'+n),forn=n==='produtos'?await api('dados/fornecedores'):[];
 const op={categoria:'alimentos bebidas limpeza higiene eletrônicos vestuário papelaria outros',unidade:'un kg lt cx pct',perfil:'operador admin'};
 const opc=c=>op[c]?op[c].split(' ').map(v=>[v,v]):c==='ativo'?[[1,'Ativo'],[0,'Inativo']]:c==='fornecedor_id'?[['','Sem fornecedor'],...forn.map(f=>[f.id,f.nome])]:null;
 const desenha=(x={})=>{$('f').innerHTML=`<input type="hidden" name="id" value="${x.id||''}">`+campos.map(c=>`<label>${c.replace('_id','')}${opc(c)?`<select name="${c}">${opc(c).map(([v,t])=>`<option value="${v}" ${String(x[c])===String(v)?'selected':''}>${e(t)}</option>`).join('')}</select>`:`<input name="${c}" type="${c==='password'?'password':'text'}" value="${e(x[c]??(['custo','estoque','minimo'].includes(c)?0:''))}">`}</label>`).join('')+'<button>Salvar</button>'};
 $('m').innerHTML=`<h1>${n==='users'?'Usuários':n}</h1><form id="f" class="card grid sm:grid-cols-3 gap-3"></form><input id="q" placeholder="Buscar" class="mb-3"><div id="l"></div>`;
 const lista=()=>{const t=$('q').value.toLowerCase();$('l').innerHTML=tab('Registros',['Nome','Detalhe',''],l.filter(x=>Object.values(x).join(' ').toLowerCase().includes(t)).map(x=>[e(x.nome||x.name),n==='produtos'?`${R(x.venda)}, estoque ${+x.estoque}${+x.estoque<=+x.minimo?' (baixo)':''}${+x.ativo?'':' (inativo)'}`:e(x.telefone||x.email),`<button data-ed="${x.id}">Editar</button> <button data-ex="${x.id}">Excluir</button>`]))};
 $('l').onclick=async ev=>{const d=ev.target.dataset;if(d.ed)desenha(l.find(x=>x.id==d.ed));if(d.ex&&confirm('Excluir este registro?')){await api(`dados/${n}/${d.ex}`,null,'DELETE');cadastro(n)}};
 $('f').onsubmit=async ev=>{ev.preventDefault();await api('dados/'+n,form('f'));cadastro(n)};$('q').oninput=lista;desenha();lista()}
setInterval(()=>{if(tela==='painel')painel()},30000);
if(perfil){menu();painel()}else login();
</script></body></html>
@endverbatim
