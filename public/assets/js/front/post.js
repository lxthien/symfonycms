(function () {
  'use strict';

  // 1. Inline 5-star Rating (POST /rating, zero jQuery/Fancybox)
  var ratingBox = document.getElementById('md-post-rating');
  if (ratingBox) {
    var endpoint = ratingBox.getAttribute('data-endpoint');
    var newsId = ratingBox.getAttribute('data-news-id');
    var stars = Array.prototype.slice.call(ratingBox.querySelectorAll('[data-star-value]'));
    var msgEl = document.getElementById('md-rating-message');
    var hasRated = false;

    function paintStars(count) {
      stars.forEach(function (btn) {
        var val = parseInt(btn.getAttribute('data-star-value'), 10) || 0;
        btn.classList.toggle('text-[#1E3A5F]', val <= count);
        btn.classList.toggle('text-slate-300', val > count);
      });
    }

    var initialVal = Math.round(parseFloat(ratingBox.getAttribute('data-initial') || '0') || 0);
    if (initialVal > 0) paintStars(initialVal);

    stars.forEach(function (btn) {
      btn.addEventListener('mouseenter', function () {
        if (!hasRated) paintStars(parseInt(btn.getAttribute('data-star-value'), 10) || 0);
      });
      btn.addEventListener('click', function () {
        if (hasRated || !endpoint || !newsId) return;
        var val = parseInt(btn.getAttribute('data-star-value'), 10) || 5;
        hasRated = true;
        paintStars(val);

        var body = new URLSearchParams();
        body.set('rating', String(val));
        body.set('newsId', String(newsId));

        fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
          body: body.toString()
        })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (msgEl) {
              msgEl.textContent = (res && res.message) ? res.message : 'Cảm ơn đánh giá của bạn.';
              msgEl.classList.remove('hidden');
            }
          })
          .catch(function () {
            hasRated = false;
          });
      });
    });

    ratingBox.addEventListener('mouseleave', function () {
      if (!hasRated) paintStars(initialVal);
    });
  }

  // 2. Comment Form AJAX Submit & Reply Handler
  var formComment = document.getElementById('form-comment');
  var responseEl = document.getElementById('comment-response');
  var replyNotice = document.getElementById('md-reply-notice');
  var replyCancel = document.getElementById('md-reply-cancel');

  if (formComment) {
    document.querySelectorAll('[data-comment-reply-id]').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        var cid = btn.getAttribute('data-comment-reply-id');
        var author = btn.getAttribute('data-comment-author') || '';
        var hiddenId = formComment.querySelector('#form_comment_id');
        if (hiddenId && cid) {
          hiddenId.value = cid;
        }
        if (replyNotice) {
          var nameSlot = replyNotice.querySelector('[data-reply-target]');
          if (nameSlot) nameSlot.textContent = author;
          replyNotice.classList.remove('hidden');
        }
        formComment.scrollIntoView({ behavior: 'smooth', block: 'center' });
        var textarea = formComment.querySelector('textarea');
        if (textarea) textarea.focus();
      });
    });

    if (replyCancel) {
      replyCancel.addEventListener('click', function () {
        var hiddenId = formComment.querySelector('#form_comment_id');
        if (hiddenId) hiddenId.value = '';
        if (replyNotice) replyNotice.classList.add('hidden');
      });
    }

    formComment.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!formComment.checkValidity()) {
        formComment.reportValidity();
        return;
      }

      var submitBtn = formComment.querySelector('button[type="submit"], input[type="submit"]');
      if (submitBtn) submitBtn.disabled = true;

      var formData = new FormData(formComment);
      var body = new URLSearchParams();
      formData.forEach(function (val, key) {
        body.append(key, String(val));
      });

      fetch(formComment.getAttribute('action') || window.location.href, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: body.toString()
      })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          var isOk = !!(res && res.status === 'success');
          var rawMsg = (res && res.message) ? String(res.message).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim() : '';
          if (responseEl) {
            responseEl.textContent = rawMsg || (isOk
              ? 'Cảm ơn bạn đã gửi bình luận. Bình luận sẽ được hiển thị sau khi duyệt.'
              : 'Không thể gửi bình luận lúc này. Vui lòng kiểm tra thông tin và thử lại.');
            responseEl.classList.toggle('border-[#C5DFCE]', isOk);
            responseEl.classList.toggle('bg-[#EFF7F2]', isOk);
            responseEl.classList.toggle('text-[#144937]', isOk);
            responseEl.classList.toggle('border-[#FECACA]', !isOk);
            responseEl.classList.toggle('bg-[#FEF2F2]', !isOk);
            responseEl.classList.toggle('text-[#7F1D1D]', !isOk);
            responseEl.classList.remove('hidden');
          }
          if (isOk) {
            window.dataLayer = window.dataLayer || [];
            window.dataLayer.push({ event: 'subscriber' });
            formComment.reset();
            var hiddenId = formComment.querySelector('#form_comment_id');
            if (hiddenId) hiddenId.value = '';
            if (replyNotice) replyNotice.classList.add('hidden');
          }
        })
        .catch(function () {
          if (responseEl) {
            responseEl.textContent = 'Không thể gửi bình luận lúc này. Vui lòng thử lại hoặc liên hệ Hotline.';
            responseEl.classList.remove('border-[#C5DFCE]', 'bg-[#EFF7F2]', 'text-[#144937]');
            responseEl.classList.add('border-[#FECACA]', 'bg-[#FEF2F2]', 'text-[#7F1D1D]');
            responseEl.classList.remove('hidden');
          }
        })
        .finally(function () {
          if (submitBtn) submitBtn.disabled = false;
        });
    });
  }
})();
