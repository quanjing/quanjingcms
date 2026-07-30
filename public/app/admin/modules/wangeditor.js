layui.define(['uploadflow'], function (exports) {
  var $ = layui.$;
  var layer = layui.layer;
  var uploadflow = layui.uploadflow;
  var cssId = 'layadmin-wangeditor-css';
  var scriptId = 'layadmin-wangeditor-script';
  var loading = null;

  function ensureCss() {
    if (document.getElementById(cssId)) {
      return;
    }

    var link = document.createElement('link');
    link.id = cssId;
    link.rel = 'stylesheet';
    link.href = '/static/wangeditor/style.css';
    document.head.appendChild(link);
  }

  function ensureAssets(callback) {
    ensureCss();

    if (window.wangEditor && typeof window.wangEditor.createEditor === 'function') {
      callback();
      return;
    }

    if (loading) {
      loading.push(callback);
      return;
    }

    loading = [callback];

    var existed = document.getElementById(scriptId);
    if (existed) {
      existed.addEventListener('load', flushLoaded, { once: true });
      existed.addEventListener('error', flushError, { once: true });
      return;
    }

    var script = document.createElement('script');
    script.id = scriptId;
    script.src = '/static/wangeditor/index.js';
    script.onload = flushLoaded;
    script.onerror = flushError;
    document.body.appendChild(script);
  }

  function flushLoaded() {
    var queue = loading || [];
    loading = null;

    layui.each(queue, function (_, cb) {
      cb();
    });
  }

  function flushError() {
    var queue = loading || [];
    loading = null;

    layui.each(queue, function (_, cb) {
      cb(new Error('wangEditor load failed'));
    });
  }

  function normalizeToolbarKeys(toolbarKeys) {
    if (toolbarKeys && toolbarKeys.length) {
      return toolbarKeys;
    }

    return [
      'header1',
      'header2',
      'header3',
      '|',
      'bold',
      'underline',
      'italic',
      'through',
      'color',
      'bgColor',
      'clearStyle',
      '|',
      'blockquote',
      'bulletedList',
      'numberedList',
      'justifyLeft',
      'justifyCenter',
      'justifyRight',
      '|',
      'insertLink',
      { key: 'group-image', title: '图片', menuKeys: ['insertImage', 'uploadImage'] },
      { key: 'group-video', title: '视频', menuKeys: ['insertVideo', 'uploadVideo'] },
      'insertTable',
      'codeBlock',
      '|',
      'undo',
      'redo'
    ];
  }

  function create(options) {
    options = options || {};

    ensureAssets(function (error) {
      if (error) {
        layer.msg(options.loadErrorMessage || '富文本编辑器加载失败');
        if (typeof options.onError === 'function') {
          options.onError(error);
        }
        return;
      }

      var E = window.wangEditor;
      var hiddenElem = $(options.hiddenElem)[0];

      if (!E || !hiddenElem) {
        layer.msg(options.loadErrorMessage || '富文本编辑器初始化失败');
        if (typeof options.onError === 'function') {
          options.onError(new Error('invalid editor options'));
        }
        return;
      }

      var editor = E.createEditor({
        selector: options.editorSelector,
        html: options.html || '',
        mode: options.mode || 'simple',
        config: {
          autoFocus: false,
          placeholder: options.placeholder || '请输入内容',
          hoverbarKeys: options.hoverbarKeys || {},
          MENU_CONF: {
            uploadImage: {
              customUpload: function (file, insertFn) {
                return uploadflow.uploadFile(file, 'image', {
                  uploadUrl: options.uploadUrl || '/api/uploadfile/upload'
                }).then(function (res) {
                  var data = res.data || {};
                  var url = data.url || '';
                  if (!url) {
                    throw new Error('图片上传失败');
                  }

                  insertFn(url, data.name || file.name || '', url);
                }).catch(function (err) {
                  layer.msg((err && err.message) || '图片上传失败');
                  throw err;
                });
              }
            },
            uploadVideo: {
              customUpload: function (file, insertFn) {
                return uploadflow.uploadFile(file, 'video', {
                  uploadUrl: options.videoUploadUrl || '/api/uploadfile/upload'
                }).then(function (res) {
                  var data = res.data || {};
                  var url = data.url || '';
                  if (!url) {
                    throw new Error('视频上传失败');
                  }

                  insertFn(url, data.poster || '');
                }).catch(function (err) {
                  layer.msg((err && err.message) || '视频上传失败');
                  throw err;
                });
              }
            }
          },
          onChange: function (instance) {
            sync(instance, hiddenElem);
            if (typeof options.onChange === 'function') {
              options.onChange(instance);
            }
          }
        }
      });

      var toolbar = E.createToolbar({
        editor: editor,
        selector: options.toolbarSelector,
        mode: options.mode || 'simple',
        config: {
          toolbarKeys: normalizeToolbarKeys(options.toolbarKeys)
        }
      });

      var toolbarObserver = normalizeToolbarButtons(options.toolbarSelector);

      sync(editor, hiddenElem);

      var result = {
        editor: editor,
        toolbar: toolbar,
        sync: function () {
          sync(editor, hiddenElem);
        },
        destroy: function () {
          if (toolbarObserver) {
            toolbarObserver.disconnect();
          }

          if (toolbar && typeof toolbar.destroy === 'function') {
            toolbar.destroy();
          }

          if (editor && typeof editor.destroy === 'function') {
            editor.destroy();
          }
        }
      };

      if (typeof options.onReady === 'function') {
        options.onReady(result);
      }
    });
  }

  function sync(editor, hiddenElem) {
    if (!editor || !hiddenElem) {
      return;
    }

    var text = trimText(editor.getText());
    hiddenElem.value = text === '' ? '' : trimText(editor.getHtml());
  }

  function trimText(value) {
    return String(value == null ? '' : value).replace(/^\s+|\s+$/g, '');
  }

  function normalizeToolbarButtons(toolbarSelector) {
    if (!toolbarSelector) {
      return null;
    }

    var toolbarElem = $(toolbarSelector)[0];
    if (!toolbarElem) {
      return null;
    }

    $(toolbarElem).find('button').attr('type', 'button');

    if (typeof MutationObserver !== 'function') {
      return null;
    }

    var observer = new MutationObserver(function () {
      $(toolbarElem).find('button').attr('type', 'button');
    });

    observer.observe(toolbarElem, {
      childList: true,
      subtree: true
    });

    return observer;
  }

  exports('wangeditor', {
    create: create
  });
});
