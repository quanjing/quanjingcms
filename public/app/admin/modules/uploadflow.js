layui.define(function (exports) {
  var $ = layui.$;

  function getDefaultEndpoints() {
    return {
      prepareUrl: '/api/uploadfile/prepare',
      uploadUrl: '/api/uploadfile/upload',
      completeUrl: '/api/uploadfile/complete'
    };
  }

  function toFormData(payload) {
    var formData = new FormData();
    var key;

    for (key in payload) {
      if (!Object.prototype.hasOwnProperty.call(payload, key)) {
        continue;
      }

      if (payload[key] === undefined || payload[key] === null) {
        continue;
      }

      formData.append(key, payload[key]);
    }

    return formData;
  }

  function requestJson(url, method, data) {
    return new Promise(function (resolve, reject) {
      $.ajax({
        url: url,
        type: method || 'POST',
        dataType: 'json',
        data: data,
        processData: !(data instanceof FormData),
        contentType: data instanceof FormData ? false : 'application/x-www-form-urlencoded; charset=UTF-8',
        success: function (res) {
          resolve(res || {});
        },
        error: function (xhr) {
          reject(xhr);
        }
      });
    });
  }

  function normalizePrepareData(res) {
    var data = (res && res.data) || {};

    return {
      uploadMode: data.upload_mode || 'server',
      uploadUrl: data.upload_url || '',
      method: (data.method || 'PUT').toUpperCase(),
      headers: data.headers || {},
      token: data.token || '',
      completeUrl: data.complete && data.complete.url ? data.complete.url : '/api/uploadfile/complete',
      completeMethod: data.complete && data.complete.method ? data.complete.method : 'POST',
      completePayload: data.complete && data.complete.payload ? data.complete.payload : {},
      scene: data.scene || 'file',
      url: data.url || '',
      fieldName: data.field_name || 'file'
    };
  }

  function uploadDirect(options) {
    var file = options.file;
    return new Promise(function (resolve, reject) {
      var xhr = new XMLHttpRequest();
      xhr.open((options.method || 'PUT').toUpperCase(), options.uploadUrl, true);

      var headers = options.headers || {};
      Object.keys(headers).forEach(function (name) {
        xhr.setRequestHeader(name, headers[name]);
      });

      xhr.upload.onprogress = function (event) {
        if (typeof options.onProgress === 'function' && event.lengthComputable) {
          options.onProgress({
            loaded: event.loaded,
            total: event.total,
            percent: event.total ? Math.round(event.loaded / event.total * 100) : 0
          });
        }
      };

      xhr.onreadystatechange = function () {
        if (xhr.readyState !== 4) {
          return;
        }

        if (xhr.status >= 200 && xhr.status < 300) {
          resolve({
            status: xhr.status,
            etag: xhr.getResponseHeader('ETag') || xhr.getResponseHeader('etag') || '',
            size: file && typeof file.size === 'number' ? file.size : 0,
            mime: file && file.type ? file.type : '',
            responseText: xhr.responseText || ''
          });
          return;
        }

        reject(new Error('upload failed: HTTP ' + xhr.status));
      };

      xhr.onerror = function () {
        reject(new Error('upload failed'));
      };

      xhr.send(file);
    });
  }

  function uploadServer(options) {
    var formData = new FormData();
    formData.append(options.fieldName || 'file', options.file);
    if (options.scene) {
      formData.append('scene', options.scene);
    }

    return requestJson(options.uploadUrl, 'POST', formData);
  }

  function completeUpload(options) {
    var payload = options.completePayload || {};
    payload.token = options.token;
    payload.size = options.size || payload.size || 0;
    payload.mime = options.mime || payload.mime || '';
    payload.etag = options.etag || payload.etag || '';

    return requestJson(options.completeUrl, options.completeMethod || 'POST', toFormData(payload));
  }

  function prepareUpload(file, scene, options) {
    options = options || {};
    var endpoints = getDefaultEndpoints();
    var payload = {
      scene: scene || 'file',
      filename: file && file.name ? file.name : '',
      size: file && file.size ? file.size : 0,
      mime: file && file.type ? file.type : ''
    };

    if (options.extraPrepareData) {
      Object.keys(options.extraPrepareData).forEach(function (key) {
        payload[key] = options.extraPrepareData[key];
      });
    }

    return requestJson(options.prepareUrl || endpoints.prepareUrl, 'POST', toFormData(payload)).then(function (res) {
      if (!res || Number(res.code) !== 200) {
        throw new Error((res && res.msg) || 'prepare failed');
      }

      return normalizePrepareData(res);
    });
  }

  function uploadFile(file, scene, options) {
    options = options || {};

    return prepareUpload(file, scene, options).then(function (prepared) {
      if (prepared.uploadMode === 'direct') {
        return uploadDirect({
          uploadUrl: prepared.uploadUrl,
          method: prepared.method,
          headers: prepared.headers,
          file: file,
          onProgress: options.onProgress
        }).then(function (result) {
          return completeUpload({
            completeUrl: prepared.completeUrl,
            completeMethod: prepared.completeMethod,
            completePayload: prepared.completePayload,
            token: prepared.token,
            size: result.size,
            mime: result.mime,
            etag: result.etag
          }).then(function (res) {
            if (!res || Number(res.code) !== 200) {
              throw new Error((res && res.msg) || '上传确认失败');
            }

            return {
              code: res.code,
              msg: res.msg,
              data: res.data || {},
              prepare: prepared,
              upload: result,
              complete: res
            };
          });
        });
      }

      return uploadServer({
        uploadUrl: options.uploadUrl || prepared.uploadUrl,
        file: file,
        scene: prepared.scene,
        fieldName: prepared.fieldName
      }).then(function (res) {
        if (!res || Number(res.code) !== 200) {
          throw new Error((res && res.msg) || '上传失败');
        }

        return {
          code: res.code,
          msg: res.msg,
          data: res.data || {},
          prepare: prepared,
          upload: res
        };
      });
    });
  }

  function bindButton(options) {
    options = options || {};
    var elem = $(options.elem);
    var input = document.createElement('input');
    var callbackContext = {
      elem: elem,
      item: elem[0],
      input: input
    };

    input.type = 'file';
    input.accept = options.acceptMime || '';
    input.style.display = 'none';
    document.body.appendChild(input);

    elem.on('click.uploadflow', function () {
      input.value = '';
      input.click();
    });

    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file) {
        return;
      }

      uploadFile(file, options.scene || 'file', options).then(function (res) {
        if (typeof options.done === 'function') {
          options.done.call(callbackContext, res, file);
        }
      }).catch(function (error) {
        if (typeof options.fail === 'function') {
          options.fail.call(callbackContext, error, file);
        }
      });
    });

    return {
      destroy: function () {
        elem.off('click.uploadflow');
        if (input && input.parentNode) {
          input.parentNode.removeChild(input);
        }
      }
    };
  }

  exports('uploadflow', {
    prepareUpload: prepareUpload,
    uploadFile: uploadFile,
    bindButton: bindButton
  });
});
