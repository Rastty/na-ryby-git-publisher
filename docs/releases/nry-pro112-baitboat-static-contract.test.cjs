const test=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const {createHash}=require('node:crypto');
// Usage: PRO112_HTML=/path/to/anonymous-rendered-v5.html node --test this-file.cjs
// Pin the input to the exact public response documented beside this test.
assert.ok(process.env.PRO112_HTML,'Set PRO112_HTML to the reviewed exact V5 HTML file');
const src=fs.readFileSync(process.env.PRO112_HTML,'utf8');
const sha=x=>createHash('sha256').update(x,'utf8').digest('hex');
const EXPECTED_SOURCE='9ed0210c6bdf25e2b1ce658952dfacaae0fdcdd8be61cb1d75b4856cb13ab3cf';
const EXPECTED_RESULT='28f30761613c343c0a0a47f0a953d601b622640cafd597cee847f0ef1dd687fb';
const a='<section class="section shell faq" aria-labelledby="faq-title">';
const ins='<section class="section shell" aria-label="Video srovnání Boatman Actor"><p>Chcete vidět Boatman Actor v praxi? Podívejte se na <a href="https://www.youtube.com/watch?v=oQrz-h_8-g8">video srovnání Boatman Actor</a>.</p></section>\n';
// Test model only: no WP, route, HTTP, ledger or authorization simulation.
function preview(bytes,section=ins){
  if(sha(bytes)!==EXPECTED_SOURCE) return null;
  if(bytes.split(a).length!==2||bytes.includes('oQrz-h_8-g8')) return null;
  const out=bytes.replace(a,section+a);
  return sha(out)===EXPECTED_RESULT ? out : null;
}
test('exact source -> one verified link and reversible bytes',()=>{
  const result=preview(src);
  assert.ok(result);
  assert.equal(result.split('https://www.youtube.com/watch?v=oQrz-h_8-g8').length,2);
  assert.equal(result.replace(ins,''),src);
  assert.equal(sha(result),EXPECTED_RESULT);
});
test('same candidate is not valid input; no duplicate link',()=>assert.equal(preview(preview(src)),null));
test('any byte drift fails closed; no stale overwrite',()=>{
  for(const s of [src+'\n',src.replace(a,''),src.replace(a,a+a),src.replace(/<title>/,'<title>x'),src.replace(/<script/,'<script type="text/plain"')])
    assert.equal(preview(s),null);
});
test('unreviewed URL or copy is rejected even on exact input',()=>{
  for(const p of [ins.replace('www.youtube.com','example.test'),ins.replace('Boatman Actor','jiný produkt'),ins+'\n'])
    assert.equal(preview(src,p),null);
});
