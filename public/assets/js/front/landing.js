(function () {
  'use strict';

  var article = document.getElementById('md-landing-content');
  if (!article) return;

  var HEADER_OFFSET = 92;

  function slugifyHeading(text, fallbackIndex) {
    var slug = (text || '')
      .trim()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/đ/g, 'd')
      .replace(/Đ/g, 'D')
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '');

    return slug || 'muc-' + fallbackIndex;
  }

  function scrollToElement(el) {
    if (!el) return;
    var top = Math.max(0, el.getBoundingClientRect().top + window.pageYOffset - HEADER_OFFSET);
    window.scrollTo({ top: top, behavior: 'smooth' });
  }

  function findTargetByHash(rawHref) {
    if (!rawHref || rawHref === '#') return null;
    var rawId = rawHref.charAt(0) === '#' ? rawHref.slice(1) : rawHref;
    var el = document.getElementById(rawId);
    if (el) return el;

    try {
      var decoded = decodeURIComponent(rawId);
      el = document.getElementById(decoded);
      if (el) return el;

      // Fallback: match heading text for legacy CKEditor accented anchor links
      var normalizedTarget = slugifyHeading(decoded, 0);
      var allHeadings = article.querySelectorAll('h2, h3, h4');
      for (var i = 0; i < allHeadings.length; i++) {
        var h = allHeadings[i];
        if (slugifyHeading(h.textContent, i + 1) === normalizedTarget) {
          return h;
        }
      }
    } catch (e) {
      return null;
    }

    return null;
  }

  // 1. Wrap CMS tables in clean horizontal-scroll wrappers for mobile safety
  article.querySelectorAll('table').forEach(function (table) {
    if (table.parentElement && table.parentElement.classList.contains('md-table-wrap')) return;
    var wrap = document.createElement('div');
    wrap.className = 'md-table-wrap';
    table.parentNode.insertBefore(wrap, table);
    wrap.appendChild(table);
  });

  // 2. Build or upgrade inline collapsible .table-of-contents (Vanilla ES6 port of legacy auto-TOC)
  function createTocHeader(isCollapsed) {
    var header = document.createElement('div');
    header.className = 'toc-header';
    header.setAttribute('role', 'button');
    header.setAttribute('tabindex', '0');
    header.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');

    header.innerHTML =
      '<span class="toc-title">' +
      '<svg class="toc-title-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
      '<line x1="8" y1="6" x2="21" y2="6"></line>' +
      '<line x1="8" y1="12" x2="21" y2="12"></line>' +
      '<line x1="8" y1="18" x2="21" y2="18"></line>' +
      '<line x1="3" y1="6" x2="3.01" y2="6"></line>' +
      '<line x1="3" y1="12" x2="3.01" y2="12"></line>' +
      '<line x1="3" y1="18" x2="3.01" y2="18"></line>' +
      '</svg>' +
      '<span>Nội dung bài viết</span>' +
      '</span>' +
      '<span class="toc-toggle' +
      (isCollapsed ? ' collapsed' : '') +
      '">' +
      '<span class="toggle-text">' +
      (isCollapsed ? 'Hiện' : 'Ẩn') +
      '</span>' +
      '<svg class="toggle-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
      '<polyline points="6 9 12 15 18 9"></polyline>' +
      '</svg>' +
      '</span>';

    return header;
  }

  function buildAutoTableOfContents(container) {
    var headings = Array.prototype.slice.call(container.querySelectorAll('h2, h3, h4')).filter(function (el) {
      if (el.closest('.table-of-contents, .key-takeaways, .post-list-shortcode, .cta-box')) {
        return false;
      }
      return (el.textContent || '').trim().length > 0;
    });

    if (headings.length < 2) {
      return null;
    }

    var usedIds = {};
    document.querySelectorAll('[id]').forEach(function (el) {
      usedIds[el.id] = true;
    });

    var rootList = document.createElement('ul');
    var lastH2Item = null;
    var lastH3Item = null;
    var firstH2 = null;

    headings.forEach(function (heading, index) {
      var tag = heading.tagName.toLowerCase();
      var text = (heading.textContent || '').replace(/\s+/g, ' ').trim();
      var id = (heading.getAttribute('id') || '').trim();

      // Ưu tiên giữ nguyên id đã tạo từ Server hoặc Admin; chỉ tự sinh khi chưa có id
      if (!id) {
        var baseSlug = slugifyHeading(text, index + 1);
        id = baseSlug;
        var suffix = 2;
        while (usedIds[id]) {
          id = baseSlug + '-' + suffix;
          suffix++;
        }
        heading.setAttribute('id', id);
      }
      usedIds[id] = true;

      if (tag === 'h2' && !firstH2) {
        firstH2 = heading;
      }

      var link = document.createElement('a');
      link.setAttribute('href', '#' + id);
      link.textContent = text;

      var item = document.createElement('li');
      item.appendChild(link);

      if (tag === 'h2') {
        rootList.appendChild(item);
        lastH2Item = item;
        lastH3Item = null;
      } else if (tag === 'h3') {
        if (lastH2Item) {
          var subList = lastH2Item.querySelector(':scope > ul');
          if (!subList) {
            subList = document.createElement('ul');
            lastH2Item.appendChild(subList);
          }
          subList.appendChild(item);
        } else {
          rootList.appendChild(item);
        }
        lastH3Item = item;
      } else {
        var parentItem = lastH3Item || lastH2Item;
        if (parentItem) {
          var nestedList = parentItem.querySelector(':scope > ul');
          if (!nestedList) {
            nestedList = document.createElement('ul');
            parentItem.appendChild(nestedList);
          }
          nestedList.appendChild(item);
        } else {
          rootList.appendChild(item);
        }
      }
    });

    var toc = document.createElement('nav');
    toc.className = 'table-of-contents';
    toc.setAttribute('aria-label', 'Mục lục nội dung bài viết');

    var tocHeader = createTocHeader(true);
    var tocContent = document.createElement('div');
    tocContent.className = 'toc-content collapsed';
    tocContent.appendChild(rootList);

    toc.appendChild(tocHeader);
    toc.appendChild(tocContent);

    if (firstH2 && firstH2.parentNode) {
      firstH2.parentNode.insertBefore(toc, firstH2);
    } else {
      container.insertBefore(toc, container.firstChild);
    }

    return toc;
  }

  function initTableOfContents() {
    var existingTocs = article.querySelectorAll('.table-of-contents');
    var toc = null;

    if (existingTocs.length === 0) {
      toc = buildAutoTableOfContents(article);
    } else if (existingTocs.length === 1) {
      toc = existingTocs[0];
    } else {
      toc = existingTocs[0];
    }

    if (!toc) return;

    // Upgrade raw CKEditor .table-of-contents if it has no .toc-header yet
    if (!toc.querySelector('.toc-header')) {
      var tocContent = document.createElement('div');
      tocContent.className = 'toc-content collapsed';

      var nodes = Array.prototype.slice.call(toc.childNodes);
      nodes.forEach(function (node) {
        if (node.nodeType === 1) {
          if (node.matches('hr#hr-toc, #main-toc')) {
            return;
          }
        }
        tocContent.appendChild(node);
      });

      var tocHeader = createTocHeader(true);
      toc.innerHTML = '';
      toc.appendChild(tocHeader);
      toc.appendChild(tocContent);
    }

    var header = toc.querySelector('.toc-header');
    var content = toc.querySelector('.toc-content');
    var toggle = toc.querySelector('.toc-toggle');
    var toggleText = toc.querySelector('.toggle-text');

    function toggleToc() {
      if (!content || !toggle) return;
      var collapsed = content.classList.toggle('collapsed');
      toggle.classList.toggle('collapsed', collapsed);
      if (toggleText) {
        toggleText.textContent = collapsed ? 'Hiện' : 'Ẩn';
      }
      if (header) {
        header.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
      }
    }

    if (header) {
      header.addEventListener('click', toggleToc);
      header.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          toggleToc();
        }
      });
    }

    // Smooth scroll with fixed-header offset for both clean & legacy CKEditor anchors
    if (content) {
      content.querySelectorAll('a[href^="#"]').forEach(function (link) {
        link.addEventListener('click', function (e) {
          var href = link.getAttribute('href');
          var targetEl = findTargetByHash(href);
          if (!targetEl) return;

          e.preventDefault();
          scrollToElement(targetEl);
          if (targetEl.id && window.history && window.history.replaceState) {
            window.history.replaceState(null, '', '#' + encodeURIComponent(targetEl.id));
          }
        });
      });
    }
  }

  initTableOfContents();

  // 3. Hero "Xem bảng giá chi tiết" quick jump + legacy hash fallback (for landing pages)
  var pricingHeading = null;
  var h2List = article.querySelectorAll('h2');
  for (var i = 0; i < h2List.length; i++) {
    var txt = (h2List[i].textContent || '').replace(/\s+/g, ' ').trim();
    if (/bảng giá|báo giá|đơn giá/i.test(txt)) {
      pricingHeading = h2List[i];
      if (!pricingHeading.getAttribute('id')) {
        pricingHeading.setAttribute('id', slugifyHeading(txt, i + 1));
      }
      break;
    }
  }

  var jumpPriceBtn = document.getElementById('md-jump-pricing');
  if (jumpPriceBtn) {
    if (pricingHeading) {
      jumpPriceBtn.href = '#' + pricingHeading.id;
      jumpPriceBtn.addEventListener('click', function (e) {
        e.preventDefault();
        scrollToElement(pricingHeading);
      });
    } else {
      jumpPriceBtn.classList.add('hidden');
    }
  }

  if (window.location.hash && window.location.hash.length > 1) {
    var directTarget = findTargetByHash(window.location.hash);
    if (directTarget) {
      setTimeout(function () {
        scrollToElement(directTarget);
      }, 120);
    } else if (/bang-bao-gia|bao-gia/i.test(window.location.hash) && pricingHeading) {
      setTimeout(function () {
        scrollToElement(pricingHeading);
      }, 160);
    }
  }
})();
