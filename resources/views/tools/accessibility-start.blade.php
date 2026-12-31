{{-- Kayıtlı tercihler sayfa çizilmeden uygulanır. Kaydı yalnızca bu sitenin sayfaları okur. --}}
@php $tool = $tools->button('erisilebilirlik'); @endphp
<script>
window.erisim={store:@js($tool['store']),days:@js($tool['days']),controls:@js($tool['controls']),state:{metin:100,acik:[]},
box(){return this.days?localStorage:sessionStorage},
apply(){const r=document.documentElement,s=this.state,v='xs sm base lg xl 2xl 3xl 4xl 5xl 6xl 7xl 8xl 9xl body lead title heading display'.split(' ');
['satir','harf','yazi','kontrast','baglanti','odak','hareket','kayan'].forEach(k=>r.toggleAttribute('data-'+k,s.acik.includes(k)));
v.forEach(n=>r.style.removeProperty('--text-'+n));r.toggleAttribute('data-metin',s.metin>100);
if(s.metin>100){const c=getComputedStyle(r);v.map(n=>[n,c.getPropertyValue('--text-'+n)]).forEach(([n,x])=>x&&r.style.setProperty('--text-'+n,`calc((${x})*${s.metin/100})`))}}};
try{const b=erisim.box(),k=JSON.parse(b.getItem(erisim.store)||'null');if(k){if(k.s>Date.now()){erisim.state={metin:erisim.controls.includes('metin')?Math.min(200,Math.max(100,+k.metin||100)):100,acik:(k.acik||[]).filter(x=>erisim.controls.includes(x))};erisim.apply()}else b.removeItem(erisim.store)}}catch(e){}
</script>
