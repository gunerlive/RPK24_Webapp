const test=require("node:test");
const assert=require("node:assert/strict");
const {ROUTES,route}=require("../public/assets/ui.js");
test("known workspace navigation routes",()=>{
  assert.deepEqual(Object.keys(ROUTES),["overview","projects","tasks","activity","releases","backup","security"]);
  for(const key of Object.keys(ROUTES))assert.equal(route("#"+key),key);
});
test("unknown hashes cannot select arbitrary DOM targets",()=>{
  for(const hash of ["","#__proto__","#constructor","#project-dialog","#../../x","#<script>"])assert.equal(route(hash),"overview");
});
