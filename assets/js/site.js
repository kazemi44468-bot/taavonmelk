document.addEventListener('DOMContentLoaded',()=>{
const isHome=!location.pathname.includes('/pages/');
const root=isHome?'./':'../';
const page=x=>root+'pages/'+x;
const groups=[
 ['بازار','fa-store',[['market.html','مرکز بازار','fa-grid-2'],['buy.html','خرید ملک','fa-home'],['properties.html','املاک','fa-building'],['requests.html','ثبت عرضه / تقاضا','fa-right-left']]],
 ['پروژه‌ها','fa-project-diagram',[['projects.html','پروژه‌های تعاونی','fa-construction'],['cooperatives.html','تعاونی‌ها','fa-handshake']]],
 ['سرمایه‌گذاری','fa-coins',[['investment.html','فرصت‌های سرمایه‌گذاری','fa-chart-pie'],['investment.html#meter','خرید متری','fa-ruler-combined'],['investment.html#share','سهام و سهم ملکی','fa-chart-pie'],['investment.html#token','توکن ملکی','fa-circle-nodes'],['investment.html#participation','مشارکت','fa-people-arrows']]],
 ['قراردادها','fa-file-contract',[['contracts.html','مرکز قراردادها','fa-file-signature'],['verification.html','اعتبارسنجی','fa-magnifying-glass'],['guarantee.html','تضمین معامله','fa-shield-halved']]],
 ['استعلام','fa-magnifying-glass',[['inquiry.html','مرکز استعلام','fa-magnifying-glass'],['inquiry.html#contract','استعلام قرارداد','fa-file-contract'],['inquiry.html#property','استعلام ملک','fa-house'],['inquiry.html#project','استعلام پروژه','fa-building'],['inquiry.html#cooperative','استعلام تعاونی','fa-handshake']]],
 ['تعاونی‌ها','fa-handshake',[['cooperatives.html','خدمات اختصاصی تعاونی‌ها','fa-handshake'],['projects.html','پروژه‌ها','fa-building'],['network.html','همکاری و شبکه','fa-network-wired']]],
 ['حقوقی','fa-gavel',[['legal.html','خدمات حقوقی','fa-scale-balanced']]],
 ['شبکه تخصصی','fa-network-wired',[['network.html','شبکه تخصصی','fa-network-wired']]],
 ['دانش','fa-book-open',[['knowledge.html','مرکز دانش','fa-book-open']]]
];
const nav=document.querySelector('.header .main-menu,.header .menu,.header .nav-menu');
if(nav){
 nav.className='main-menu';
 nav.innerHTML='<a class="home-link" href="'+root+'index.html"><i class="fas fa-house"></i> خانه</a><a href="'+page('about.html')+'"><i class="fas fa-circle-info"></i> درباره ما</a>'+groups.map(([label,icon,items])=>'<div class="menu-item has-sub"><a href="'+page(items[0][0])+'"><i class="fas '+icon+'"></i> '+label+' <span class="nav-submenu-icon"><i class="fas fa-layer-group"></i></span></a><div class="submenu">'+items.map(([href,text,subicon])=>'<a href="'+page(href)+'"><i class="fas '+subicon+'"></i> '+text+'</a>').join('')+'</div></div>').join('')+'<a class="contact-link" href="'+page('contact.html')+'"><i class="fas fa-phone"></i> تماس</a><a class="login-link" href="'+page('login.html')+'"><i class="fas fa-right-to-bracket"></i> ورود / ثبت‌نام</a>';
}
const style=document.createElement('style');
style.textContent=`
.header .nav{position:relative;display:flex;align-items:center;gap:8px;min-height:62px}
.header .brand{flex:0 0 auto;min-width:0}
.header .main-menu{margin-inline-start:auto;display:flex!important;align-items:center;justify-content:center;gap:0!important;width:max-content!important;max-width:calc(100% - 245px)!important;background:rgba(247,250,249,.98)!important;border:1px solid #d7e5e1!important;border-radius:9px!important;padding:2px 4px!important;box-shadow:0 3px 12px rgba(8,127,120,.07)!important;direction:rtl;overflow:visible!important}
.header .main-menu>a,.header .main-menu .menu-item>a{position:relative;display:flex!important;align-items:center!important;justify-content:center!important;gap:3px!important;padding:5px 7px!important;border:0!important;border-radius:6px!important;font-size:10px!important;font-weight:600!important;line-height:1.3!important;white-space:nowrap!important;transition:all .18s ease!important}
.header .main-menu>a:not(:last-child)::before,.header .main-menu .menu-item::before{content:'|';position:absolute;right:-1px;color:#b8c9c5;font-weight:400;font-size:9px;pointer-events:none}
.header .main-menu>a:first-child::before{display:none}
.header .main-menu>a:hover,.header .main-menu .menu-item:hover>a,.header .main-menu>a:focus-visible,.header .main-menu .menu-item:focus-within>a{background:#fff!important;color:#087f78!important;box-shadow:0 3px 9px rgba(8,127,120,.08)!important;transform:none!important}
.header .main-menu .menu-item{position:relative!important;display:flex!important}
.header .main-menu .menu-item>a>i{font-size:9px;color:#087f78}
.header .nav-submenu-icon{display:inline-flex!important;align-items:center;justify-content:center;color:#b49345;font-size:7px;margin-right:1px}
.header .submenu{position:absolute!important;top:calc(100% + 5px)!important;right:0!important;left:auto!important;min-width:178px!important;max-width:230px!important;padding:4px!important;display:block!important;visibility:hidden!important;opacity:0!important;pointer-events:none!important;transform:translateY(-4px)!important;background:#fff!important;border:1px solid #dfeae7!important;border-radius:9px!important;box-shadow:0 10px 28px rgba(8,127,120,.15)!important;z-index:9999!important;transition:opacity .16s ease,transform .16s ease,visibility .16s ease!important}
.header .menu-item:hover>.submenu,.header .menu-item:focus-within>.submenu{visibility:visible!important;opacity:1!important;pointer-events:auto!important;transform:none!important}
.header .submenu a{display:flex!important;align-items:center!important;gap:7px!important;width:100%!important;padding:7px 8px!important;border-radius:6px!important;font-size:10px!important;white-space:nowrap!important;color:#163c3a!important}
.header .submenu a i{width:14px;text-align:center;color:#087f78;font-size:9px}
.header .submenu a:hover{background:#eef7f5!important;color:#087f78!important}
.header .login-link{color:#087f78!important;font-weight:700!important}
.header .login-link i,.header .contact-link i{font-size:9px}
.header .home-link{color:#087f78!important}
@media(max-width:1180px){.header .main-menu{max-width:calc(100% - 210px)!important}.header .main-menu>a,.header .main-menu .menu-item>a{font-size:9px!important;padding:5px 5px!important}.header .main-menu>a:not(:last-child)::before,.header .main-menu .menu-item::before{font-size:8px}}
@media(max-width:920px){.header .main-menu{max-width:calc(100% - 190px)!important}.header .main-menu>a,.header .main-menu .menu-item>a{font-size:8px!important;padding:4px 4px!important}.header .brand-title{font-size:21px!important}}
@media(max-width:820px){
.header .main-menu{display:none!important}
.header .main-menu.open{display:flex!important;position:absolute!important;top:calc(100% + 4px)!important;right:0!important;left:0!important;max-width:none!important;width:100%!important;flex-direction:column!important;align-items:stretch!important;justify-content:flex-start!important;padding:7px!important;background:#fff!important;border-radius:11px!important;box-shadow:0 12px 30px rgba(0,0,0,.12)!important;overflow:hidden!important}
.header .main-menu.open>a,.header .main-menu.open .menu-item>a{width:100%!important;justify-content:space-between!important;padding:8px 10px!important;font-size:11px!important;border-bottom:1px solid #edf2f0!important;border-radius:6px!important}
.header .main-menu.open>a:not(:last-child)::before,.header .main-menu.open .menu-item::before{display:none!important}
.header .main-menu.open .menu-item{display:block!important}
.header .main-menu.open .submenu{position:static!important;display:none!important;visibility:hidden!important;opacity:0!important;transform:none!important;box-shadow:none!important;border:0!important;padding:2px 8px!important;max-width:none!important}
.header .main-menu.open .menu-item:hover>.submenu,.header .main-menu.open .menu-item:focus-within>.submenu{display:block!important;visibility:visible!important;opacity:1!important}
.header .menu-toggle{display:block!important;margin-inline-start:auto}
.header .nav{min-height:56px}
.header .brand-title{font-size:19px!important}
.header .brand-sub{font-size:8px!important}
}
`;
document.head.appendChild(style);
const footer=document.querySelector('footer.footer');
if(footer)footer.innerHTML='<div class="container footer-grid"><div><div class="footer-logo"><span class="footer-mark">ت</span><strong class="footer-name">گروه تعاون ملک ایرانیان</strong></div><p>شبکه تخصصی خرید، فروش، سرمایه‌گذاری، قرارداد و خدمات تخصصی املاک با تمرکز ویژه بر تعاونی‌های مسکن.</p></div><div><h3>بازار و خدمات</h3><a href="'+page('market.html')+'">مرکز بازار</a><a href="'+page('properties.html')+'">املاک</a><a href="'+page('projects.html')+'">پروژه‌ها</a><a href="'+page('investment.html')+'">سرمایه‌گذاری</a></div><div><h3>معامله و استعلام</h3><a href="'+page('requests.html')+'">عرضه / تقاضا</a><a href="'+page('inquiry.html')+'">استعلام</a><a href="'+page('contracts.html')+'">قراردادها</a><a href="'+page('verification.html')+'">اعتبارسنجی</a></div><div><h3>ارتباط</h3><a href="'+page('cooperatives.html')+'">خدمات اختصاصی تعاونی‌ها</a><a href="'+page('network.html')+'">شبکه تخصصی</a><a href="'+page('about.html')+'">درباره ما</a><a href="'+page('contact.html')+'">تماس با ما</a></div></div><div class="container footer-bottom">© ۱۴۰۵ گروه تعاون ملک ایرانیان — تمامی حقوق محفوظ است</div>';
if(!document.querySelector('.mobile-bottom-nav')){const n=document.createElement('nav');n.className='mobile-bottom-nav';n.innerHTML='<a href="'+root+'index.html"><b>⌂</b><span>خانه</span></a><a href="'+page('market.html')+'"><b>▦</b><span>بازار</span></a><a href="'+page('requests.html')+'"><b>＋</b><span>عرضه/تقاضا</span></a><a href="'+page('inquiry.html')+'"><b>⌕</b><span>استعلام</span></a><a href="'+page('contracts.html')+'"><b>▤</b><span>قرارداد</span></a>';document.body.appendChild(n)}
if(!document.querySelector('.back-to-top')){const b=document.createElement('button');b.className='back-to-top';b.innerHTML='<i class="fas fa-arrow-up"></i>';b.setAttribute('aria-label','بازگشت به بالا');document.body.appendChild(b);b.addEventListener('click',()=>window.scrollTo({top:0,behavior:'smooth'}))}
});