$(document).ready(function()
{
   $("#indexTabs2").tabs(
   {
      show: false,
      hide: false,
      event: 'click',
      active: false,
      collapsible: false
   });
   $("#indexTabs2").tabs('rotate', 4000, false);
   var Carousel1Opts =
   {
      delay: 6000,
      duration: 800,
      easing: 'easeInElastic',
      mode: 'drop',
      direction: 'down',
      pagination: true,
      pagination_img_default: 'images/bullet.png',
      pagination_img_active: 'images/bullet2.png',
      pause: null,
      start: 2
   };
   $("#wb_Carousel1").attr('dir', 'ltr');
   $("#Carousel1").carouseleffects(Carousel1Opts);
   $("#indexLayer1").stickylayer({orientation: 4, position: [0, 65], delay: 500, keepOriginalPos: true});
   var indexCarousel1Opts =
   {
      delay: 6000,
      duration: 800,
      easing: 'easeInElastic',
      mode: 'drop',
      direction: 'down',
      pagination: true,
      pagination_img_default: 'images/bullet.png',
      pagination_img_active: 'images/bullet2.png',
      pause: null,
      start: 0
   };
   $("#wb_indexCarousel1").attr('dir', 'ltr');
   $("#indexCarousel1").carouseleffects(indexCarousel1Opts);
   var indexCarousel2Opts =
   {
      delay: 6000,
      duration: 800,
      easing: 'easeInElastic',
      mode: 'drop',
      direction: 'down',
      pagination: true,
      pagination_img_default: 'images/bullet.png',
      pagination_img_active: 'images/bullet2.png',
      pause: null,
      start: 0
   };
   $("#wb_indexCarousel2").attr('dir', 'ltr');
   $("#indexCarousel2").carouseleffects(indexCarousel2Opts);
   var indexCarousel3Opts =
   {
      delay: 6000,
      duration: 800,
      easing: 'easeInElastic',
      mode: 'drop',
      direction: 'down',
      pagination: true,
      pagination_img_default: 'images/bullet.png',
      pagination_img_active: 'images/bullet2.png',
      pause: null,
      start: 0
   };
   $("#wb_indexCarousel3").attr('dir', 'ltr');
   $("#indexCarousel3").carouseleffects(indexCarousel3Opts);
   $("#indexTabs1").tabs(
   {
      show: false,
      hide: false,
      event: 'click',
      active: false,
      collapsible: false
   });
});
