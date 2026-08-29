document.addEventListener('DOMContentLoaded',()=>{
const root=location.pathname.includes('/pages/')?'../':'./';
const page=x=>root+'pages/'+x;
const groups=[
 ['درباره ما',[['about.html','درباره گروه']]],
 ['بازار',[['market.html','مرکز بازار'],['buy.html','خرید ملک'],['properties.html','املاک'],['requests.html','ثبت عرضه / تقاضا']]],
 ['پروژه‌ها',[['projects.html','پروژه‌های تعاونی'],['cooperatives.html','تعاونی‌ها']]],
 ['سرمایه‌گذاری',[['investment.html','فرصت‌های سرمایه‌گذاری'],['investment.html#meter','خرید متری'],['investment.html#share','سهام و سهم ملکی'],['investment.html#token','توکن ملکی'],['investment.html#participation','مشارکت']]],
 ['تعاونی‌ها',[['cooperatives.html','خدمات اختصاصی'],['projects.html','پروژه‌ها'],['network.html','همکاری و شبکه']]],
 ['استعلام',[['inquiry.html','مرکز استعلام'],['inquiry.html#contract','استعلام قرارداد'],['inquiry.html#property','استعلام ملک'],['inquiry.html#project','استعلام پروژه'],['inquiry.html#cooperative','استعلام تعاونی']]],
 ['قرارداد و اطمینان',[['contracts.html','مرکز قراردادها'],['verification.html','اعتبارسنجی'],['guarantee.html','تضمین معامله'],['trust.html','مدیریت اطمینان']]],
 ['شبکه تخصصی',[['network.html','شبکه تخصصی']]],
 ['دانش',[['knowledge.html','مرکز دانش']]]
];
const nav=document.querySelector('.header .main-menu,.header .menu,.header .nav-menu');
if(nav){
 nav.className='main-menu';
 nav.innerHTML='<a class="home-link" href="'+root+'index.html">خانه</a>'+groups.map(([label,items])=>'<div class="menu-item has-sub"><a href="'+page(items[0][0])+'">'+label+'<span class="nav-submenu-icon" aria-hidden="true"><i class="fas fa-layer-group"></i></span></a><div class="submenu">'+items.map(([href,text])=>'<a href="'+page(href)+'">'+text+'</a>').join('')+'</div></div>').join('')+'<a class="contact-link" href="'+page('contact.html')+'">تماس</a><a class="login-link" href="'+page('login.html')+'">ورود / ثبت‌نام</a>';
}
const style=document.createElement('style');
style.textContent=`
.header .nav{position:relative;display:flex;align-items:center;gap:10px;min-height:66px}
.header .brand{flex:0 0 auto;min-width:0}
.header .main-menu{margin-inline-start:auto;margin-inline-end:0;display:flex;align-items:center;justify-content:flex-end;gap:2px;width:max-content;max-width:calc(100% - 300px);background:rgba(245,248,247,.97);border:1px solid #dfeae7;border-radius:10px;padding:3px;box-shadow:0 4px 14px rgba(8,127,120,.07);direction:rtl}
.header .main-menu>a,.header .main-menu .menu-item>a{display:flex;align-items:center;justify-content:center;gap:4px;padding:6px 7px;border:1px solid transparent;border-radius:7px;font-size:10px;font-weight:600;line-height:1.4;white-space:nowrap;transition:.2s ease}
.header .main-menu>a:hover,.header .main-menu .menu-item:hover>a,.header .main-menu>a:focus-visible,.header .main-menu .menu-item:focus-within>a{background:#fff;border-color:#c4e2dd;color:#087f78;transform:translateY(-1px)}
.header .main-menu .menu-item{position:relative;display:flex}
.header .nav-submenu-icon{display:inline-flex;align-items:center;justify-content:center;color:#b49345;font-size:8px;margin-right:1px}
.header .submenu{position:absolute!important;top:calc(100% + 5px)!important;right:0!important;left:auto!important;min-width:175px!important;padding:4px!important;display:block!important;visibility:hidden!important;opacity:0!important;transform:translateY(-5px)!important;background:#fff!important;border:1px solid #dfeae7!important;border-radius:10px!important;box-shadow:0 12px 30px rgba(8,127,120,.15)!important;z-index:5000!important;transition:opacity .18s ease,transform .18s ease,visibility .18s ease!important}
.header .menu-item:hover>.submenu,.header .menu-item:focus-within>.submenu{visibility:visible!important;opacity:1!important;transform:none!important}
.header .submenu a{display:block!important;width:100%!important;padding:7px 9px!important;border-radius:7px!important;font-size:10px!important;white-space:nowrap!important}
.header .submenu a:hover{background:#eef7f5!important;color:#087f78!important}
.header .login-link{color:#087f78!important;font-weight:700!important}
@media(max-width:1180px){.header .main-menu{max-width:calc(100% - 270px)}.header .main-menu>a,.header .main-menu .menu-item>a{font-size:9px;padding:5px 6px}}
@media(max-width:900px){.header .main-menu{display:none!important}.header .menu-toggle{display:block!important;margin-inline-start:auto}.header .nav{min-height:60px}.header .brand-title{font-size:19px!important}.header .brand-sub{font-size:8px!important}}
`;
document.head.appendChild(style);
const footer=document.querySelector('footer.footer');
if(footer)footer.innerHTML='<div class="container footer-grid"><div><div class="footer-logo"><span class="footer-mark">ت</span><strong class="footer-name">گروه تعاون ملک ایرانیان</strong></div><p>شبکه تخصصی خرید، فروش، سرمایه‌گذاری، قرارداد و خدمات تخصصی املاک با تمرکز ویژه بر تعاونی‌های مسکن.</p></div><div><h3>بازار و خدمات</h3><a href="'+page('market.html')+'">مرکز بازار</a><a href="'+page('properties.html')+'">املاک</a><a href="'+page('projects.html')+'">پروژه‌ها</a><a href="'+page('investment.html')+'">سرمایه‌گذاری</a></div><div><h3>معامله و استعلام</h3><a href="'+page('requests.html')+'">عرضه / تقاضا</a><a href="'+page('inquiry.html')+'">استعلام</a><a href="'+page('contracts.html')+'">قراردادها</a><a href="'+page('verification.html')+'">اعتبارسنجی</a></div><div><h3>ارتباط</h3><a href="'+page('cooperatives.html')+'">خدمات اختصاصی تعاونی‌ها</a><a href="'+page('network.html')+'">شبکه تخصصی</a><a href="'+page('about.html')+'">درباره ما</a><a href="'+page('contact.html')+'">تماس با ما</a></div></div><div class="container footer-bottom">© ۱۴۰۵ گروه تعاون ملک ایرانیان — تمامی حقوق محفوظ است</div>';
if(!document.querySelector('.mobile-bottom-nav')){const n=document.createElement('nav');n.className='mobile-bottom-nav';n.innerHTML='<a href="'+root+'index.html"><b>⌂</b><span>خانه</span></a><a href="'+page('market.html')+'"><b>▦</b><span>بازار</span></a><a href="'+page('requests.html')+'"><b>＋</b><span>عرضه/تقاضا</span></a><a href="'+page('inquiry.html')+'"><b>⌕</b><span>استعلام</span></a><a href="'+page('contracts.html')+'"><b>▤</b><span>قرارداد</span></a>';document.body.appendChild(n)}
if(!document.querySelector('.back-to-top')){const b=document.createElement('button');b.className='back-to-top';b.innerHTML='<i class="fas fa-arrow-up"></i>';b.setAttribute('aria-label','بازگشت به بالا');document.body.appendChild(b);b.addEventListener('click',()=>window.scrollTo({top:0,behavior:'smooth'}))}
const toggle=document.querySelector('.menu-toggle');if(toggle){toggle.addEventListener('click',()=>{const menu=document.querySelector('.main-menu');if(menu)menu.classList.toggle('mobile-open')})}
});