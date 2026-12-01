const ALLOWED_TAGS = new Set([
  'h1', 'h2', 'h3', 'h4',
  'p', 'br', 'hr',
  'strong', 'em', 'u', 's',
  'ul', 'ol', 'li',
  'blockquote', 'code', 'pre',
  'a',
]);

const DROP_TAGS = new Set([
  'script', 'style', 'iframe', 'object', 'embed',
  'svg', 'math', 'form', 'input', 'textarea',
  'button', 'select', 'meta', 'link', 'noscript',
]);

const BLOCK_TAGS = new Set([
  'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
  'p', 'li', 'blockquote', 'pre', 'div', 'hr',
]);

const TAG_ALIASES = {
  b: 'strong',
  i: 'em',
  strike: 's',
  del: 's',
};

const HTML_TAG_REGEX = /<\/?(?:h[1-6]|p|br|strong|b|em|i|u|s|strike|del|ul|ol|li|blockquote|hr|a|code|pre|div|span)\b[^>]*>/i;

const escapeHtml = (text) =>
  String(text)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');

const isSafeUrl = (url) => {
  const trimmed = String(url || '').trim();
  if (!trimmed) return false;
  return /^(https?:\/\/|mailto:)/i.test(trimmed);
};

const formatInlineMarkdown = (rawText) => {
  let html = escapeHtml(rawText);

  html = html.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, (_, label, url) => {
    const cleanUrl = url.replace(/&amp;/g, '&').trim();
    if (!isSafeUrl(cleanUrl)) {
      return label;
    }
    return `<a href="${escapeHtml(cleanUrl)}" target="_blank" rel="noopener noreferrer">${label}</a>`;
  });

  html = html.replace(/`([^`]+)`/g, '<code>$1</code>');
  html = html.replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>');
  html = html.replace(/__([^_\n]+)__/g, '<strong>$1</strong>');
  html = html.replace(/~~([^~\n]+)~~/g, '<s>$1</s>');
  html = html.replace(/\*([^*\n]+)\*/g, '<em>$1</em>');

  return html;
};

export const markdownToHtml = (rawText) => {
  const normalized = String(rawText || '').replace(/\r\n?/g, '\n').trim();
  if (!normalized) return '';

  const lines = normalized.split('\n');
  const blocks = [];
  let paragraphLines = [];
  let listType = null;
  let listItems = [];
  let quoteLines = [];

  const flushParagraph = () => {
    if (!paragraphLines.length) return;
    blocks.push(`<p>${paragraphLines.map(formatInlineMarkdown).join('<br>')}</p>`);
    paragraphLines = [];
  };

  const flushList = () => {
    if (!listItems.length || !listType) return;
    const tag = listType === 'ol' ? 'ol' : 'ul';
    const itemsHtml = listItems.map((item) => `<li><p>${formatInlineMarkdown(item)}</p></li>`).join('');
    blocks.push(`<${tag}>${itemsHtml}</${tag}>`);
    listType = null;
    listItems = [];
  };

  const flushQuote = () => {
    if (!quoteLines.length) return;
    blocks.push(`<blockquote><p>${quoteLines.map(formatInlineMarkdown).join('<br>')}</p></blockquote>`);
    quoteLines = [];
  };

  for (const line of lines) {
    const trimmed = line.trim();

    if (trimmed === '') {
      flushParagraph();
      flushList();
      flushQuote();
      continue;
    }

    const headingMatch = trimmed.match(/^(#{1,4})\s+(.+)$/);
    if (headingMatch) {
      flushParagraph();
      flushList();
      flushQuote();
      const level = headingMatch[1].length;
      blocks.push(`<h${level}>${formatInlineMarkdown(headingMatch[2])}</h${level}>`);
      continue;
    }

    if (/^(?:-{3,}|\*{3,})$/.test(trimmed)) {
      flushParagraph();
      flushList();
      flushQuote();
      blocks.push('<hr>');
      continue;
    }

    const quoteMatch = trimmed.match(/^>\s?(.*)$/);
    if (quoteMatch) {
      flushParagraph();
      flushList();
      quoteLines.push(quoteMatch[1]);
      continue;
    }

    const ulMatch = trimmed.match(/^[-*•]\s+(.+)$/);
    if (ulMatch) {
      flushParagraph();
      flushQuote();
      if (listType !== 'ul') {
        flushList();
        listType = 'ul';
      }
      listItems.push(ulMatch[1]);
      continue;
    }

    const olMatch = trimmed.match(/^\d+[.)]\s+(.+)$/);
    if (olMatch) {
      flushParagraph();
      flushQuote();
      if (listType !== 'ol') {
        flushList();
        listType = 'ol';
      }
      listItems.push(olMatch[1]);
      continue;
    }

    flushList();
    flushQuote();
    paragraphLines.push(line);
  }

  flushParagraph();
  flushList();
  flushQuote();

  return blocks.join('');
};

const unwrapNode = (node) => {
  const parent = node.parentNode;
  if (!parent) return;
  while (node.firstChild) {
    parent.insertBefore(node.firstChild, node);
  }
  parent.removeChild(node);
};

const sanitizeDomNode = (doc, parent) => {
  const children = Array.from(parent.childNodes);

  for (const child of children) {
    if (child.nodeType === 8) {
      parent.removeChild(child);
      continue;
    }

    if (child.nodeType !== 1) {
      continue;
    }

    let tag = child.tagName.toLowerCase();

    if (DROP_TAGS.has(tag)) {
      parent.removeChild(child);
      continue;
    }

    sanitizeDomNode(doc, child);

    let element = child;
    if (TAG_ALIASES[tag]) {
      const replacement = doc.createElement(TAG_ALIASES[tag]);
      while (element.firstChild) {
        replacement.appendChild(element.firstChild);
      }
      parent.replaceChild(replacement, element);
      element = replacement;
      tag = element.tagName.toLowerCase();
    }

    if (!ALLOWED_TAGS.has(tag)) {
      unwrapNode(element);
      continue;
    }

    if (tag === 'a') {
      const href = element.getAttribute('href') || '';
      if (!isSafeUrl(href)) {
        unwrapNode(element);
        continue;
      }

      for (const attr of Array.from(element.attributes)) {
        element.removeAttribute(attr.name);
      }
      element.setAttribute('href', href.trim());
      element.setAttribute('target', '_blank');
      element.setAttribute('rel', 'noopener noreferrer');
      continue;
    }

    for (const attr of Array.from(element.attributes)) {
      element.removeAttribute(attr.name);
    }
  }
};

const assignHeadingAnchors = (root, prefix = 'section') => {
  let index = 0;
  const headings = root.querySelectorAll('h1, h2, h3');

  for (const heading of headings) {
    const text = (heading.textContent || '').trim();
    if (!text) continue;
    index += 1;
    const slug = text
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '')
      .slice(0, 40);
    heading.setAttribute('id', `${prefix}-${index}${slug ? `-${slug}` : ''}`);
  }
};

export const sanitizeRichHtml = (rawHtml, options = {}) => {
  const trimmed = String(rawHtml || '').trim();
  if (!trimmed) return '';

  if (typeof DOMParser === 'undefined') {
    return trimmed;
  }

  const parser = new DOMParser();
  const doc = parser.parseFromString(`<div>${trimmed}</div>`, 'text/html');
  const root = doc.body.firstElementChild;
  if (!root) return '';

  sanitizeDomNode(doc, root);
  if (options.withHeadingIds) {
    assignHeadingAnchors(root, options.headingPrefix || 'rt-sec');
  }

  return root.innerHTML.trim();
};

export const containsRichHtml = (value) => HTML_TAG_REGEX.test(String(value || ''));

export const toSafeHtml = (raw, options = {}) => {
  const value = String(raw || '').replace(/\r\n?/g, '\n').trim();
  if (!value) return '';

  if (containsRichHtml(value)) {
    return sanitizeRichHtml(value, options);
  }

  return sanitizeRichHtml(markdownToHtml(value), options);
};

export const extractHeadings = (safeHtml) => {
  const html = String(safeHtml || '').trim();
  if (!html || typeof DOMParser === 'undefined') return [];

  const parser = new DOMParser();
  const doc = parser.parseFromString(`<div>${html}</div>`, 'text/html');
  const nodes = doc.body.querySelectorAll('h1[id], h2[id]');

  return Array.from(nodes)
    .map((el) => ({
      id: el.getAttribute('id') || '',
      level: el.tagName.toLowerCase(),
      text: (el.textContent || '').trim(),
    }))
    .filter((item) => item.id && item.text);
};

const hasChildBlock = (element) => {
  for (const child of element.childNodes) {
    if (child.nodeType !== 1) continue;
    if (BLOCK_TAGS.has(child.tagName.toLowerCase()) || hasChildBlock(child)) {
      return true;
    }
  }
  return false;
};

export const extractPlainText = (raw) => {
  const value = String(raw || '').replace(/\r\n?/g, '\n');
  if (!value) return '';

  if (!containsRichHtml(value) || typeof DOMParser === 'undefined') {
    return value;
  }

  const parser = new DOMParser();
  const doc = parser.parseFromString(`<div>${value}</div>`, 'text/html');
  const root = doc.body.firstElementChild;
  if (!root) return '';

  const segments = [];
  let inlineBuffer = '';

  const flushInline = () => {
    if (inlineBuffer !== '') {
      segments.push(inlineBuffer);
      inlineBuffer = '';
    }
  };

  const collect = (node) => {
    if (node.nodeType === 3) {
      inlineBuffer += node.textContent || '';
      return;
    }

    if (node.nodeType !== 1) return;

    const tag = node.tagName.toLowerCase();
    if (DROP_TAGS.has(tag)) return;

    if (tag === 'br') {
      inlineBuffer += '\n';
      return;
    }

    if (tag === 'hr') {
      flushInline();
      return;
    }

    if (!BLOCK_TAGS.has(tag)) {
      for (const child of node.childNodes) {
        collect(child);
      }
      return;
    }

    flushInline();

    if (hasChildBlock(node)) {
      for (const child of node.childNodes) {
        collect(child);
      }
      flushInline();
      return;
    }

    let blockText = '';
    const collectInlineOnly = (n) => {
      if (n.nodeType === 3) {
        blockText += n.textContent || '';
      } else if (n.nodeType === 1) {
        const t = n.tagName.toLowerCase();
        if (DROP_TAGS.has(t)) return;
        if (t === 'br') {
          blockText += '\n';
          return;
        }
        for (const c of n.childNodes) {
          collectInlineOnly(c);
        }
      }
    };

    for (const child of node.childNodes) {
      collectInlineOnly(child);
    }
    segments.push(blockText);
  };

  for (const child of root.childNodes) {
    collect(child);
  }
  flushInline();

  return segments.join('\n').replace(/\r\n?/g, '\n');
};

