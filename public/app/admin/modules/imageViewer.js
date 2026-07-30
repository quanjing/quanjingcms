layui.define(['layer'], function(exports){
  var $ = layui.$;
  var layer = layui.layer;
  var styleId = 'LAY-admin-image-viewer-style';

  function ensureStyle() {
    if (document.getElementById(styleId)) {
      return;
    }

    var css = [
      '.layui-layer-admin-image-viewer{background:transparent !important;box-shadow:none !important;}',
      '.layui-layer-admin-image-viewer .layui-layer-content{height:100% !important;overflow:hidden;background:rgba(0,0,0,.3);}',
      '.admin-image-viewer{position:relative;width:100%;height:100%;color:#fff;overflow:hidden;user-select:none;}',
      '.admin-image-viewer__toolbar{position:absolute;top:18px;left:50%;transform:translateX(-50%);display:flex;align-items:center;gap:10px;padding:10px 14px;border-radius:999px;background:rgba(24,24,24,.68);backdrop-filter:blur(10px);z-index:20;}',
      '.admin-image-viewer__button{min-width:42px;height:42px;padding:0 12px;border:0;border-radius:21px;background:rgba(255,255,255,.14);color:#fff;font-size:14px;line-height:42px;text-align:center;cursor:pointer;transition:background .2s ease,opacity .2s ease;}',
      '.admin-image-viewer__button:hover{background:rgba(255,255,255,.24);}',
      '.admin-image-viewer__button[disabled]{opacity:.35;cursor:not-allowed;}',
      '.admin-image-viewer__meta{display:flex;align-items:center;gap:10px;padding:0 8px;font-size:13px;color:rgba(255,255,255,.78);white-space:nowrap;}',
      '.admin-image-viewer__stage{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;overflow:hidden;cursor:grab;}',
      '.admin-image-viewer.is-dragging .admin-image-viewer__stage{cursor:grabbing;}',
      '.admin-image-viewer__image{max-width:82vw;max-height:80vh;transform-origin:center center;transition:transform .12s ease;box-shadow:0 18px 44px rgba(0,0,0,.35);}',
      '.admin-image-viewer.is-dragging .admin-image-viewer__image{transition:none;}',
      '.admin-image-viewer__status{position:absolute;left:50%;bottom:24px;transform:translateX(-50%);display:flex;align-items:center;gap:14px;padding:10px 16px;border-radius:999px;background:rgba(24,24,24,.58);backdrop-filter:blur(10px);z-index:20;}',
      '.admin-image-viewer__title{max-width:36vw;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:13px;color:rgba(255,255,255,.92);}',
      '.admin-image-viewer__counter,.admin-image-viewer__zoom{font-size:13px;color:rgba(255,255,255,.72);}',
      '.admin-image-viewer__loading,.admin-image-viewer__empty{position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);padding:12px 18px;border-radius:999px;background:rgba(24,24,24,.62);font-size:14px;color:rgba(255,255,255,.86);z-index:10;}',
      '@media screen and (max-width: 768px){',
      '.admin-image-viewer__toolbar{top:auto;bottom:82px;max-width:calc(100vw - 24px);overflow-x:auto;}',
      '.admin-image-viewer__status{bottom:20px;max-width:calc(100vw - 24px);}',
      '.admin-image-viewer__title{max-width:42vw;}',
      '.admin-image-viewer__image{max-width:92vw;max-height:72vh;}',
      '}'
    ].join('');

    $('<style id="' + styleId + '"></style>').text(css).appendTo('head');
  }

  function clamp(value, min, max) {
    return Math.min(max, Math.max(min, value));
  }

  function normalizeImages(images) {
    var result = [];

    $.each(images || [], function (_, item) {
      var src = '';
      var title = '';

      if (typeof item === 'string') {
        src = item;
      } else if (item && item.src) {
        src = item.src;
        title = item.title || '';
      }

      if (src) {
        result.push({
          src: src,
          title: title
        });
      }
    });

    return result;
  }

  function resetTransform(state) {
    state.scale = 1;
    state.rotate = 0;
    state.translateX = 0;
    state.translateY = 0;
  }

  function applyTransform($root, state) {
    $root.find('.admin-image-viewer__image').css(
      'transform',
      'translate(' + state.translateX + 'px, ' + state.translateY + 'px) scale(' + state.scale + ') rotate(' + state.rotate + 'deg)'
    );
    $root.find('[data-role="zoom-value"]').text(Math.round(state.scale * 100) + '%');
  }

  function updateMeta($root, state) {
    var total = state.images.length;
    var current = state.images[state.index] || {};

    $root.find('[data-role="counter"]').text(total ? (state.index + 1) + ' / ' + total : '0 / 0');
    $root.find('[data-role="title"]').text(current.title || current.src || '图片预览');
    $root.find('[data-action="prev"],[data-action="next"]').prop('disabled', total <= 1);
  }

  function renderEmpty($root, message) {
    $root.find('.admin-image-viewer__image').hide().attr('src', '');
    $root.find('[data-role="loading"]').hide();
    $root.find('[data-role="empty"]').text(message).show();
  }

  function renderImage($root, state) {
    var current = state.images[state.index];
    var $image = $root.find('.admin-image-viewer__image');
    var $loading = $root.find('[data-role="loading"]');
    var $empty = $root.find('[data-role="empty"]');

    updateMeta($root, state);

    if (!current) {
      renderEmpty($root, '暂无图片');
      return;
    }

    resetTransform(state);
    applyTransform($root, state);

    $empty.hide();
    $loading.show();
    $image.hide();
    $image.off('.adminImageViewer');
    $image.on('load.adminImageViewer', function () {
      $loading.hide();
      $image.show();
    });
    $image.on('error.adminImageViewer', function () {
      renderEmpty($root, '图片加载失败');
    });
    $image.attr('src', current.src);
  }

  function switchImage($root, state, index) {
    var total = state.images.length;

    if (!total) {
      return;
    }

    if (index < 0) {
      index = total - 1;
    }

    if (index >= total) {
      index = 0;
    }

    state.index = index;
    renderImage($root, state);
  }

  function adjustZoom($root, state, delta) {
    state.scale = clamp(Math.round((state.scale + delta) * 100) / 100, 0.2, 6);
    applyTransform($root, state);
  }

  function bindEvents($root, state, layerIndex) {
    var namespace = '.adminImageViewer' + layerIndex;

    $root.on('click', '[data-action]', function () {
      var action = $(this).data('action');

      if (action === 'prev') {
        switchImage($root, state, state.index - 1);
        return;
      }

      if (action === 'next') {
        switchImage($root, state, state.index + 1);
        return;
      }

      if (action === 'zoom-in') {
        adjustZoom($root, state, 0.2);
        return;
      }

      if (action === 'zoom-out') {
        adjustZoom($root, state, -0.2);
        return;
      }

      if (action === 'rotate-left') {
        state.rotate -= 90;
        applyTransform($root, state);
        return;
      }

      if (action === 'rotate-right') {
        state.rotate += 90;
        applyTransform($root, state);
        return;
      }

      if (action === 'reset') {
        resetTransform(state);
        applyTransform($root, state);
        return;
      }

      if (action === 'close') {
        layer.close(layerIndex);
      }
    });

    $root.find('.admin-image-viewer__stage').on('wheel' + namespace, function (event) {
      var originalEvent = event.originalEvent || {};
      var delta = originalEvent.deltaY < 0 ? 0.1 : -0.1;

      event.preventDefault();
      adjustZoom($root, state, delta);
    });

    $root.find('.admin-image-viewer__stage').on('dblclick' + namespace, function () {
      resetTransform(state);
      applyTransform($root, state);
    });

    $root.find('.admin-image-viewer__stage').on('mousedown' + namespace, function (event) {
      if (!$root.find('.admin-image-viewer__image').attr('src')) {
        return;
      }

      state.dragging = true;
      state.startX = event.clientX;
      state.startY = event.clientY;
      state.originX = state.translateX;
      state.originY = state.translateY;
      $root.addClass('is-dragging');
      event.preventDefault();
    });

    $(document).on('mousemove' + namespace, function (event) {
      if (!state.dragging) {
        return;
      }

      state.translateX = state.originX + (event.clientX - state.startX);
      state.translateY = state.originY + (event.clientY - state.startY);
      applyTransform($root, state);
    });

    $(document).on('mouseup' + namespace, function () {
      state.dragging = false;
      $root.removeClass('is-dragging');
    });

    $(document).on('keydown' + namespace, function (event) {
      if (event.keyCode === 27) {
        layer.close(layerIndex);
        return;
      }

      if (event.keyCode === 37) {
        switchImage($root, state, state.index - 1);
        return;
      }

      if (event.keyCode === 39) {
        switchImage($root, state, state.index + 1);
        return;
      }

      if (event.keyCode === 38) {
        adjustZoom($root, state, 0.2);
        return;
      }

      if (event.keyCode === 40) {
        adjustZoom($root, state, -0.2);
      }
    });
  }

  function buildContent() {
    return [
      '<div class="admin-image-viewer">',
        '<div class="admin-image-viewer__toolbar">',
          '<button type="button" class="admin-image-viewer__button" data-action="prev">上一张</button>',
          '<button type="button" class="admin-image-viewer__button" data-action="next">下一张</button>',
          '<button type="button" class="admin-image-viewer__button" data-action="zoom-out">-</button>',
          '<div class="admin-image-viewer__meta">',
            '<span class="admin-image-viewer__zoom" data-role="zoom-value">100%</span>',
          '</div>',
          '<button type="button" class="admin-image-viewer__button" data-action="zoom-in">+</button>',
          '<button type="button" class="admin-image-viewer__button" data-action="rotate-left">左转</button>',
          '<button type="button" class="admin-image-viewer__button" data-action="rotate-right">右转</button>',
          '<button type="button" class="admin-image-viewer__button" data-action="reset">重置</button>',
          '<button type="button" class="admin-image-viewer__button" data-action="close">关闭</button>',
        '</div>',
        '<div class="admin-image-viewer__stage">',
          '<img class="admin-image-viewer__image" src="" alt="preview">',
          '<div class="admin-image-viewer__loading" data-role="loading">加载中...</div>',
          '<div class="admin-image-viewer__empty" data-role="empty" style="display:none;">暂无图片</div>',
        '</div>',
        '<div class="admin-image-viewer__status">',
          '<span class="admin-image-viewer__counter" data-role="counter">0 / 0</span>',
          '<span class="admin-image-viewer__title" data-role="title"></span>',
        '</div>',
      '</div>'
    ].join('');
  }

  function open(options) {
    var images = normalizeImages(options && options.images);
    var initialIndex = options && typeof options.index === 'number' ? options.index : 0;
    var openedLayerIndex = 0;
    var state = {
      images: images,
      index: clamp(initialIndex, 0, images.length ? images.length - 1 : 0),
      scale: 1,
      rotate: 0,
      translateX: 0,
      translateY: 0,
      dragging: false,
      startX: 0,
      startY: 0,
      originX: 0,
      originY: 0
    };

    ensureStyle();

    return layer.open({
      type: 1,
      title: false,
      closeBtn: 0,
      area: ['100%', '100%'],
      shade: 0.3,
      shadeClose: true,
      move: false,
      resize: false,
      anim: -1,
      skin: 'layui-layer-admin-image-viewer',
      content: buildContent(),
      success: function (layero, layerIndex) {
        openedLayerIndex = layerIndex;
        var $root = layero.find('.admin-image-viewer');

        bindEvents($root, state, layerIndex);
        renderImage($root, state);
      },
      end: function () {
        $(document).off('.adminImageViewer' + openedLayerIndex);
      }
    });
  }

  function openFrom(selector, currentElement) {
    var images = [];
    var currentIndex = 0;

    $(selector).each(function () {
      var $item = $(this);
      var src = $item.data('src') || $item.attr('src');

      if (!src) {
        return;
      }

      if (this === currentElement) {
        currentIndex = images.length;
      }

      images.push({
        src: src,
        title: $item.data('name') || $item.attr('alt') || ''
      });
    });

    return open({
      images: images,
      index: currentIndex
    });
  }

  exports('imageViewer', {
    open: open,
    openFrom: openFrom
  });
});
