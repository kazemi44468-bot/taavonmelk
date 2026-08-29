$(document).ready(function()
{
   $("#indexLayer1").stickylayer({orientation: 4, position: [0, 65], delay: 500, keepOriginalPos: true});
   $("#indexTabs2").tabs(
   {
      show: false,
      hide: false,
      event: 'click',
      active: 3,
      collapsible: true
   }).find(".ui-tabs-nav").sortable();
   $("#SlideShow4").conveyerbelt({speed:3, spacing: 5});
   $("a[data-rel='sal1400PhotoGallery1']").attr('rel', 'sal1400PhotoGallery1');
   $("#sal1400PhotoGallery1").magnificPopup({delegate:'a', type:'image', gallery: {enabled: true, navigateByImgClick: true}});
});
