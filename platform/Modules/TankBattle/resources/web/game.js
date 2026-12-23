const dirs=[[0,-1],[1,0],[0,1],[-1,0]], keys=['ArrowLeft','ArrowUp','ArrowDown','ArrowRight','Space']
const held=new Set(), items=[['↑','#ffcf51','火力','升级至最高 3 级'],['+','#ff7671','维修','恢复 1 条生命'],['◇','#62dbff','护盾','无敌 6 秒']]
let field,grid,player,enemies,shots,drops,sparks,delay,clock,terrain
const ui=Vue.createApp({
 data:()=>({names:['青松哨站','赤沙峡谷','冰封港口'],items,map:0,state:'待命',life:3,level:1,score:0,kills:0,best:0}),
 computed:{playing(){return ['战斗','暂停'].includes(this.state)}},
 methods:{
 select(i){this.map=i;this.state='待命';reset()},
 action(){const wasPlaying=this.playing;this.select(this.map);if(!wasPlaying)this.state='战斗'},
 pause(){if(this.playing)this.state=this.state==='暂停'?'战斗':'暂停';held.clear()},
 press(e,i){e.target.setPointerCapture(e.pointerId);held.add(keys[i])},
 release(i){held.delete(keys[i])}
 }
}).mount('#game')
function layout(m){
 const a=Array.from({length:15},()=>Array(21).fill(0))
 // Mirror terrain around both axes
 function block(x,y,w,h,t){
 for(let i=x;i<x+w;i++)for(let j=y;j<y+h;j++)
 for(let X of [i,20-i])for(let Y of [j,14-j])a[Y][X]=t
 }
 block(0,0,1,2,4);block(4,1,2,1,1)
 if(m===0){
 block(2,3,4,1,1);block(5,4,1,2,2);block(8,2,1,3,1)
 block(0,5,2,2,4);block(3,6,1,2,3);block(7,7,2,1,2);block(10,5,1,1,4)
 }else if(m===1){
 block(2,2,1,4,1);block(4,4,3,1,2);block(7,1,1,2,4)
 block(9,3,2,1,1);block(7,6,3,1,1);block(1,7,4,1,4)
 }else{
 block(0,3,5,1,3);block(6,2,1,3,1);block(8,4,3,1,3)
 block(2,5,2,1,2);block(5,6,1,2,3);block(8,7,1,1,1);block(9,1,1,1,2)
 }
 return a
}
const palettes=[['#344b40','#bb6747','#748893','#267999','#256138'],['#72513b','#cc7650','#867a76','#30888b','#847337'],['#445863','#987073','#91aabd','#24689d','#367675']]
function rect(c,color,...args){c.fillStyle=color;c.fillRect(...args)}
function tile(x,y){
 const c=terrain.getContext('2d'),t=grid[y][x],p=palettes[ui.map],v=p[t]
 c.save();c.translate(x*40,y*40)
 rect(c,p[0],0,0,40,40);rect(c,'#0001',0,0,39,39)
 for(let i=0;i<9;i++)rect(c,i%2?'#0002':'#fff1',(x*37+y*21+i*17)%36,(x*17+y*19+i*13)%37,4,3)
 if(t)rect(c,'#162127',0,0,40,40)
 if(t===1)for(let j=0;j<4;j++)for(let i=0;i<40;){
 let w=j%2&&i===0?10:Math.min(20,40-i)
 rect(c,v,i,j*10,w-2,8);rect(c,'#ffd39888',i,j*10,w-2,2);i+=w
 }
 if(t===2){rect(c,v,1,1,37,36);rect(c,'#ffffff55',1,1,37,4);rect(c,'#18253366',6,7,27,25);rect(c,v,8,10,23,22)
 for(let i of [3,33])for(let j of [4,31])rect(c,'#263544',i,j,3,3)}
 if(t===3){rect(c,v,0,0,40,40);for(let i=0;i<4;i++)rect(c,'#79dafa88',3+i%2*13,i*10+5,17,3)}
 if(t===4)for(let i of [0,20])for(let j of [0,20]){
 rect(c,v,i,j,19,18);rect(c,'#cbff8044',i+2,j,14,5);rect(c,'#0003',i+9,j+10,10,8)}
 c.restore()
}
function tank(c,x,y,d,color){
 c.save();c.translate(x,y);c.rotate(d*Math.PI/2)
 const r=(...args)=>rect(c,...args)
 r('#0c151b',-18,-16,36,34)
 for(let i of [-16,9])for(let j=-14;j<16;j+=6)r('#586269',i,j,7,4)
 r(color,-12,-14,24,29);r('#0005',-12,9,24,6);r('#fff7',-12,-14,24,3)
 r('#101822',-5,-21,10,22);r(color,-3,-20,6,16)
 r('#192126',-10,-9,20,20);r(color,-8,-8,16,16);r('#fff7',-8,-8,16,3);r('#0006',-4,-3,8,8)
 c.restore()
}
const green='#bbfa56',make=(x,y,d)=>({x,y,d,cool:0,left:0,shield:0})
function reset(){
 Object.assign(ui,{life:3,kills:0,level:1,score:0})
 grid=layout(ui.map);terrain=document.createElement('canvas');terrain.width=840;terrain.height=600
 grid.forEach((row,y)=>row.forEach((_,x)=>tile(x,y)))
 player=make(10,13,0);player.shield=3
 enemies=[2,10,18].map(x=>make(x,0,2))
 drops=[[10,11,0],[6,7,1],[14,7,2]].map(([x,y,t])=>({x,y,t}))
 shots=[];sparks=[];clock=delay=0;held.clear()
}
const near=(a,b,r)=>Math.abs(a.x-b.x)<r&&Math.abs(a.y-b.y)<r
function move(a,dir,speed,dt){
 if(!a.left&&dir!==undefined){
 a.d=dir
 const [dx,dy]=dirs[dir],x=a.x+dx,y=a.y+dy
 if(grid[y]?.[x]===0&&![player,...enemies].some(b=>b!==a&&(near(b,{x,y},.99)||b.left&&b.tx===x&&b.ty===y))){
 a.tx=x;a.ty=y;a.left=1
 }
 }
 if(a.left){
 a.left=Math.max(0,a.left-speed*dt)
 a.x=a.tx-dirs[a.d][0]*a.left;a.y=a.ty-dirs[a.d][1]*a.left
 }
}
function fire(a){
 const friend=a===player
 if(a.cool>0)return
 a.cool=friend?[0,.38,.25,.16][ui.level]:1.4+Math.random()
 shots.push({x:a.x,y:a.y,d:a.d,friend})
}
function burst(a){
 for(let i=0;i<15;i++)sparks.push({...a,vx:Math.random()*6-3,vy:Math.random()*6-3,time:Math.random()*.4})
}
function tick(dt){
 clock+=dt;delay-=dt;player.shield-=dt;player.cool-=dt
 const k=[...held].reverse().find(k=>k!=='Space')
 move(player,[3,0,2,1][keys.indexOf(k)],5,dt)
 if(held.has('Space'))fire(player)
 drops=drops.filter(p=>{
 if(!near(p,player,.6))return true
 if(!p.t)ui.level=Math.min(3,ui.level+1)
 if(p.t===1)ui.life=Math.min(5,ui.life+1)
 if(p.t===2)player.shield=6
 ui.score+=25;return false
 })
 if(delay<=0&&enemies.length<Math.min(4,12-ui.kills)){
 const a=make([2,10,18][Math.floor(Math.random()*3)],0,2)
 if(![player,...enemies].some(b=>near(a,b,2)))enemies.push(a)
 delay=2
 }
 for(const a of enemies){
 a.cool-=dt
 const dx=player.x-a.x,dy=player.y-a.y
 let d=a.d
 if(!a.left){
 const aim=Math.abs(dx)<.45?(dy>0?2:0):Math.abs(dy)<.45?(dx>0?1:3):undefined
 d=aim??(Math.random()<.4?Math.floor(Math.random()*4):Math.random()<.5?(dx>0?1:3):(dy>0?2:0))
 if(aim!==undefined||Math.random()<.32){a.d=d;fire(a)}
 }
 move(a,d,1.7+ui.kills*.06,dt)
 }
 sparks=sparks.filter(p=>{p.x+=p.vx*dt;p.y+=p.vy*dt;return (p.time-=dt)>0})
 shots=shots.filter(s=>{
 if(ui.state!=='战斗')return false
 const speed=s.friend?12+ui.level:7
 s.x+=dirs[s.d][0]*dt*speed;s.y+=dirs[s.d][1]*dt*speed
 const x=Math.round(s.x),y=Math.round(s.y),t=grid[y]?.[x]
 if(t===1){grid[y][x]=0;tile(x,y);burst(s)}
 if(t!==0&&t!==3)return false
 if(s.friend){
 const a=enemies.find(b=>near(b,s,.49))
 if(!a)return true
 enemies.splice(enemies.indexOf(a),1);burst(a);ui.kills++;ui.score+=100
 if(ui.kills%2===0)drops.push({x:a.x,y:a.y,t:[0,2,0,1,2][ui.kills/2-1]??0})
 if(ui.kills===12)ui.state='战斗胜利'
 }else{
 if(!near(player,s,.46))return true
 if(player.shield<=0){burst(player);player.shield=2;if(--ui.life===0)ui.state='战斗失败'}
 }
 return false
 })
 if(ui.score>ui.best){ui.best=ui.score;try{localStorage.tankBest=ui.best}catch{}}
}
const pos=n=>Math.round(n*40)+20
function draw(){
 const c=field
 c.drawImage(terrain,0,0)
 c.textAlign='center'
 for(const p of drops){
 const x=pos(p.x),y=pos(p.y)+Math.round(2*Math.sin(clock*4))
 rect(c,'#111a21',x-16,y-16,32,32);rect(c,items[p.t][1],x-13,y-13,26,26)
 c.font='bold 24px monospace';c.fillStyle='#111a21';c.fillText(items[p.t][0],x,y+8)
 }
 for(const a of [...enemies,player]){
 const x=pos(a.x),y=pos(a.y)
 tank(c,x,y,a.d,a===player?green:'#ff6356')
 if(a.shield>0){c.strokeStyle='#73eaff';c.lineWidth=2;c.beginPath();c.arc(x,y,25,0,7);c.stroke()}
 }
 for(const s of shots)rect(c,s.friend?'#fffb82':'#ff9866',pos(s.x)-4,pos(s.y)-4,8,8)
 for(const s of sparks)rect(c,s.time>.15?'#ffdb69':'#ff793d',pos(s.x),pos(s.y),6,6)
 if(!ui.playing&&ui.state==='待命'){
 c.fillStyle=green;c.font='bold 16px monospace';c.fillText('YOU',420,590)
 }else if(ui.state!=='战斗'){
 rect(c,'#091116bb',0,0,840,600);c.fillStyle=green;c.font='bold 42px sans-serif';c.fillText(ui.state,420,295)
 c.font='20px sans-serif';c.fillStyle='white';c.fillText(ui.playing?'按 P 继续':'得分  '+ui.score,420,340)
 }
}
const context=id=>document.getElementById(id).getContext('2d')
field=context('field');tank(context('logo'),20,21,0,green)
ui.names.forEach((_,i)=>layout(i).forEach((row,y)=>row.forEach((t,x)=>rect(context('m'+i),t?palettes[i][t]:['#46684e','#926c49','#597686'][i],6*x,6*y,6,6))))
try{ui.best=Number(localStorage.tankBest)||0}catch{}
reset()
const key=e=>({KeyA:keys[0],KeyW:keys[1],KeyS:keys[2],KeyD:keys[3]})[e.code]||e.code
onkeydown=e=>{
 if(e.code==='KeyP'&&!e.repeat)ui.pause()
 if(keys.includes(key(e))&&ui.playing){e.preventDefault();held.add(key(e))}
}
onkeyup=e=>held.delete(key(e))
onblur=()=>{if(ui.state==='战斗')ui.pause()}
let last=performance.now()
function frame(time){
 let dt=Math.min(.08,(time-last)/1000);last=time
 while(dt>0&&ui.state==='战斗'){tick(Math.min(dt,.01));dt-=.01}
 draw();requestAnimationFrame(frame)
}
requestAnimationFrame(frame)
