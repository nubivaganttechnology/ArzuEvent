  </main>

  <footer class="border-t border-slate-200 bg-white py-5 text-center text-xs text-slate-500">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3">
      <div class="flex items-center gap-2">
        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
        <span>ARZU EVENT Management Portal</span>
      </div>
      <div>
        <span>Authenticated as <strong class="text-slate-800"><?= htmlspecialchars($_SESSION['admin_user'] ?? 'Admin') ?></strong></span>
      </div>
    </div>
  </footer>

  <?php
    $phpPostMax = function_exists('parseIniBytes') ? parseIniBytes((string)ini_get('post_max_size')) : 0;
    $phpUploadMax = function_exists('parseIniBytes') ? parseIniBytes((string)ini_get('upload_max_filesize')) : 0;
    $maxSingleFileBytes = $phpUploadMax > 0 ? min($phpUploadMax, 2097152) : 2097152;
    $maxTotalPostBytes = $phpPostMax > 0 ? $phpPostMax : 8388608;
    $phpMaxFileUploads = max(1, intval(ini_get('max_file_uploads') ?: 20));
  ?>
  <script>
    (function () {
      var maxSingle = <?= (int)$maxSingleFileBytes ?>;
      var maxTotal = <?= (int)$maxTotalPostBytes ?>;
      var maxFilesCount = <?= (int)$phpMaxFileUploads ?>;
      var safeTotalBudget = Math.max(1048576, Math.min(maxTotal - 524288, Math.floor(maxTotal * 0.88)));

      function fmtMb(bytes) {
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
      }

      function shrinkImageFile(file, targetBytes) {
        return new Promise(function (resolve) {
          if (!file || !file.type || file.type.indexOf('image/') !== 0 || file.type === 'image/gif') {
            resolve(file);
            return;
          }
          var url = URL.createObjectURL(file);
          var img = new Image();
          img.onload = function () {
            URL.revokeObjectURL(url);
            var origW = img.naturalWidth || img.width;
            var origH = img.naturalHeight || img.height;
            if (!origW || !origH) {
              resolve(file);
              return;
            }
            var maxSides = [2400, 1920, 1600, 1280, 1024, 800];
            var qualities = [0.85, 0.76, 0.66, 0.56, 0.45];
            var outMime = (file.type === 'image/webp') ? 'image/webp' : 'image/jpeg';
            var outExt = (outMime === 'image/webp') ? '.webp' : '.jpg';
            var si = 0;
            var qi = 0;

            function attempt() {
              if (si >= maxSides.length) {
                resolve(file);
                return;
              }
              var maxSide = maxSides[si];
              var scale = Math.min(1, maxSide / Math.max(origW, origH));
              var w = Math.max(1, Math.round(origW * scale));
              var h = Math.max(1, Math.round(origH * scale));
              var canvas = document.createElement('canvas');
              canvas.width = w;
              canvas.height = h;
              var ctx = canvas.getContext('2d');
              if (outMime === 'image/jpeg') {
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, w, h);
              }
              ctx.drawImage(img, 0, 0, w, h);
              canvas.toBlob(function (blob) {
                if (!blob) {
                  resolve(file);
                  return;
                }
                if (blob.size <= targetBytes || (si === maxSides.length - 1 && qi === qualities.length - 1)) {
                  var newName = (file.name || 'image').replace(/\.[^.]+$/, '') + outExt;
                  resolve(new File([blob], newName, { type: outMime, lastModified: Date.now() }));
                  return;
                }
                qi++;
                if (qi >= qualities.length) {
                  qi = 0;
                  si++;
                }
                attempt();
              }, outMime, qualities[qi]);
            }
            attempt();
          };
          img.onerror = function () {
            URL.revokeObjectURL(url);
            resolve(file);
          };
          img.src = url;
        });
      }

      document.querySelectorAll('form[enctype="multipart/form-data"]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
          if (form.dataset.arzuShrunk === '1') {
            return;
          }
          var inputs = form.querySelectorAll('input[type="file"]');
          var allFiles = [];
          var totalSize = 0;
          var needsShrink = false;

          for (var i = 0; i < inputs.length; i++) {
            var files = inputs[i].files;
            if (!files) continue;
            for (var j = 0; j < files.length; j++) {
              allFiles.push(files[j]);
              totalSize += files[j].size;
              if (files[j].size > maxSingle) {
                needsShrink = true;
              }
            }
          }

          if (allFiles.length > maxFilesCount) {
            e.preventDefault();
            alert('You selected ' + allFiles.length + ' files, which exceeds the server limit of ' + maxFilesCount + ' files per upload. Please upload up to ' + maxFilesCount + ' photos at a time.');
            return;
          }

          if (totalSize > safeTotalBudget) {
            needsShrink = true;
          }
          if (!needsShrink || allFiles.length === 0) {
            return;
          }

          e.preventDefault();
          var submitBtn = form.querySelector('button[type="submit"]');
          var origBtnText = submitBtn ? submitBtn.textContent : '';
          if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Optimizing & Uploading...';
          }

          var perFileTarget = Math.min(maxSingle - 65536, Math.max(131072, Math.floor(safeTotalBudget / allFiles.length)));
          var tasks = [];

          for (var k = 0; k < inputs.length; k++) {
            (function (inputEl) {
              var files = inputEl.files;
              if (!files || files.length === 0) return;
              var filePromises = [];
              for (var m = 0; m < files.length; m++) {
                (function (f) {
                  if (f.size > perFileTarget) {
                    filePromises.push(shrinkImageFile(f, perFileTarget));
                  } else {
                    filePromises.push(Promise.resolve(f));
                  }
                })(files[m]);
              }
              tasks.push(
                Promise.all(filePromises).then(function (processed) {
                  if (typeof DataTransfer !== 'undefined') {
                    var dt = new DataTransfer();
                    processed.forEach(function (pf) { dt.items.add(pf); });
                    inputEl.files = dt.files;
                  }
                })
              );
            })(inputs[k]);
          }

          Promise.all(tasks).then(function () {
            var finalTotal = 0;
            for (var n = 0; n < inputs.length; n++) {
              var fs = inputs[n].files;
              if (!fs) continue;
              for (var p = 0; p < fs.length; p++) {
                if (fs[p].size > maxSingle) {
                  throw new Error('File "' + fs[p].name + '" (' + fmtMb(fs[p].size) + ') could not be compressed under the ' + fmtMb(maxSingle) + ' server limit.');
                }
                finalTotal += fs[p].size;
              }
            }
            if (finalTotal >= maxTotal) {
              throw new Error('Selected files total ' + fmtMb(finalTotal) + ', exceeding the server limit (' + fmtMb(maxTotal) + '). Please upload fewer photos at once.');
            }
            form.dataset.arzuShrunk = '1';
            HTMLFormElement.prototype.submit.call(form);
          }).catch(function (err) {
            if (submitBtn) {
              submitBtn.disabled = false;
              submitBtn.textContent = origBtnText;
            }
            alert(err && err.message ? err.message : 'Unable to optimize selected images. Please choose smaller files.');
          });
        });
      });
    })();
  </script>

</body>
</html>
