jQuery(function ($) {
  // Перехватываем клик по кнопке (используем делегирование, чтобы работало в любых условиях)
  $(document).on("click", "#woo-load-more", function (e) {
    e.preventDefault();

    var button = $(this),
      textSpan = button.find("span"),
      data = {
        action: "loadmore_products",
        page: button.data("current-page"),
        query_vars: woo_ajax_params.query_vars,
      };

    $.ajax({
      url: woo_ajax_params.ajaxurl,
      data: data,
      type: "POST",
      beforeSend: function (xhr) {
        button.addClass("loading");
        textSpan.text("Загрузка...");
      },
      success: function (data) {
        if (data) {
          // Сброс таб-фильтров на странице каталога и категории при подгрузке новых товаров
          $(".button-filter-js.active").removeClass("active");
          $(".products-loadmore-js .d-none").removeClass("d-none");

          button.removeClass("loading");
          textSpan.text("Загрузить еще");

          // Вставляем полученные карточки товаров внутрь вашей сетки .products-loadmore-js
          $(".products-loadmore-js").append(data);

          var current_page = button.data("current-page");
          current_page++;
          button.data("current-page", current_page);

          // Если дошли до максимальной страницы — скрываем блок с кнопкой
          if (current_page == button.data("max-pages")) {
            button.closest(".catalog-product__more").remove();
          }
        } else {
          button.closest(".catalog-product__more").remove();
        }
      },
    });
  });
});
