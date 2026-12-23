// Admin > Users > Map: one numbered pin per city. Names go in as text, never as HTML.
(()=>{
const pins=JSON.parse(document.getElementById('map-data').textContent).filter(p=>p.at);
const map=L.map('user-map',{scrollWheelZoom:false}).setView([12.3,122.6],6);
map.attributionControl.setPrefix('<a href="https://leafletjs.com">Leaflet</a>');
// OpenStreetMap refuses tiles without a referrer; this sends the site address only, not the page.
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:18,referrerPolicy:'strict-origin-when-cross-origin',
  attribution:'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'}).addTo(map);
const el=(tag,text,props={})=>Object.assign(document.createElement(tag),{textContent:text},props);
const link=(text,href)=>el('a',text,{href});
pins.forEach(p=>{
  const size=p.n>99?46:p.n>9?38:32,place=p.city+', '+p.province;
  const box=el('div','',{className:'map-popup'}),list=el('ul','');
  p.people.forEach(u=>{const li=el('li','');li.append(link(u.name,'/admin/user?id='+u.id));list.append(li);});
  box.append(el('strong',place),el('small',p.n+(p.n===1?' examinee':' examinees')),
    link('Open in the user list','/admin/users?'+new URLSearchParams({province:p.province,city:p.city})),list);
  L.marker(p.at,{title:place+': '+p.n,alt:place+': '+p.n,icon:L.divIcon({className:'map-pin',html:String(p.n),iconSize:[size,size]})}).addTo(map).bindPopup(box,{maxHeight:200});
});
if(pins.length)map.fitBounds(pins.map(p=>p.at),{padding:[40,40],maxZoom:11});
})();
