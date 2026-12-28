// Run with Node + Playwright + Chrome and php-cgi on PATH, from the project root.
const {chromium}=require('playwright');
const {spawnSync,execFileSync}=require('node:child_process');
const assert=require('node:assert/strict');
const path=require('node:path');
const fs=require('node:fs');
const temp=fs.mkdtempSync(path.resolve('var','qa-'));
fs.writeFileSync(path.join(temp,'qa.ini'), ['sys_temp_dir','session.save_path','upload_tmp_dir'].map(key=>key+'="'+temp.replaceAll('\\','/')+'"').join('\n'));
const env={...process.env,TEMP:temp,TMP:temp,PHP_INI_SCAN_DIR:temp,APP_ENV:'test',DB_DSN:process.env.QA_DSN || 'sqlite:'+path.join(temp,'test.sqlite')};
const manage=(...args)=>execFileSync('php',['bin/manage.php',...args],{env});
manage('demo');
const origin='http://localhost';
const errors=[];
async function bridge(route){
  const req=route.request();
  const url=new URL(req.url());
  if(url.origin!==origin)return route.abort();
  if(/^\/assets\/[a-z0-9-]+\.(css|js|webp|svg)$/.test(url.pathname))return route.fulfill({path:'public'+url.pathname});
  let input=req.postDataBuffer()||Buffer.alloc(0);
  const headers=await req.allHeaders();
  // Chrome omits file bytes from intercepted multipart request data.
  if (headers['content-type']?.startsWith('multipart/')) {
    const data=req.frame().page().multipart;
    headers['content-type']=data[0];
    input=Buffer.from(data[1]);
  }
  const result=spawnSync('php-cgi',['-d','session.save_path='+temp,'-d','sys_temp_dir='+temp,'-d','upload_tmp_dir='+temp,'-d','log_errors=1','-d','display_errors=0'],{
    input,windowsHide:true,maxBuffer:6e6,env:{...env,
      SCRIPT_FILENAME:path.resolve('public/index.php'),SCRIPT_NAME:'/index.php',REQUEST_URI:url.pathname+url.search,
      SERVER_NAME:'localhost',SERVER_PROTOCOL:'HTTP/1.1',SERVER_PORT:'80',REDIRECT_STATUS:'200',
      REQUEST_METHOD:req.method(),GATEWAY_INTERFACE:'CGI/1.1',REMOTE_ADDR:'127.0.0.1',
      QUERY_STRING:url.search.slice(1),HTTP_COOKIE:headers.cookie||'',HTTP_HOST:url.host,
      CONTENT_LENGTH:String(input.length),CONTENT_TYPE:headers['content-type']||''}});
  if(result.error)throw result.error;
  if(result.stderr.length) errors.push(result.stderr.toString());
  const i=result.stdout.indexOf('\r\n\r\n');
  const body=result.stdout.subarray(i+4);
  const out={};
  let status=200;
  for(const line of result.stdout.subarray(0,i).toString().split('\r\n')){
    const split=line.indexOf(': ');
    const key=line.slice(0,split).toLowerCase();
    if(key==='status')status=parseInt(line.slice(split+2));
    else out[key]=line.slice(split+2);
  }
  if(status>=500)errors.push([url.href,status,body.toString().slice(0,300)]);
  // A redirect following a fulfilled route normally goes to the network.
  // Use a top-level refresh so the next GET also goes through CGI.
  if(status===303) {
    assert(out.location.startsWith('/'));
    out.refresh='0;url='+out.location;
    delete out.location;
    return route.fulfill({status:200,headers:out,body:'Redirecting'});
  }
  await route.fulfill({status,headers:out,body});
}
async function page(browser,width=1440){
  const p=await browser.newPage({viewport:{width,height:1000}});
  await p.route('**/*',bridge);
  p.setDefaultTimeout(5500);
  p.on('pageerror',e=>errors.push(e.message));
  return p;
}
const home=async (p,url='/')=>p.goto(origin+url);
async function main(browser){
  const p=await page(browser);
  await home(p);
  console.log(await p.title(),await p.locator('.card').count(),errors.slice(0,2));
  for(const width of [1440,390,320,768,1024]){
    await p.setViewportSize({width,height:width===1440?1010:890});
    await p.waitForTimeout(200);
    const wide=await p.evaluate(()=>document.documentElement.scrollWidth);
    console.log(width,wide,await p.evaluate(()=>window.scrollY));
    if(process.env.SHOTS) await p.screenshot({path:'var/home'+width+'.png'});
    assert.equal(wide,width);
  }
  assert.equal(await p.locator('.card').count(),9);
  if(process.env.SMOKE)return;
  await require('./flows.cjs')({p,browser,page,home,manage,assert,origin,errors});
}
(async()=>{
  const browser=await chromium.launch({channel:'chrome'});
  try{await main(browser);assert.deepEqual(errors,[]);console.log('PASS');}
  finally{
    if(errors.length)console.error(errors.slice(0,3));
    await browser.close();
    if(path.dirname(temp)===path.resolve('var') && path.basename(temp).startsWith('qa-')) fs.rmSync(temp,{recursive:true});
  }
})().catch(e=>{console.error(e);process.exitCode=1});
