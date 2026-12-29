const GOOGLE_FONT_MAP = {
  Montserrat: 'Montserrat:wght@400;600;700;800;900',
  Teko: 'Teko:wght@400;500;600;700',
  Rajdhani: 'Rajdhani:wght@500;600;700',
  Oswald: 'Oswald:wght@500;600;700',
  Poppins: 'Poppins:wght@400;600;700;800',
  Roboto: 'Roboto:wght@400;500;700;900',
  Bebas: 'Bebas+Neue',
  'Bebas Neue': 'Bebas+Neue',
};

const loadedFontFamilies = new Set();
const imageCache = new Map();

export function argbToCssColor(argb, fallback = 'rgba(0,0,0,0)') {
  if (argb === null || argb === undefined || argb === '') return fallback;
  if (typeof argb === 'string') {
    if (argb.startsWith('#') || argb.startsWith('rgb')) return argb;
    const parsed = Number(argb);
    if (!Number.isFinite(parsed)) return fallback;
    argb = parsed;
  }
  const value = Number(argb) >>> 0;
  const a = ((value >>> 24) & 255) / 255;
  const r = (value >>> 16) & 255;
  const g = (value >>> 8) & 255;
  const b = value & 255;
  return `rgba(${r}, ${g}, ${b}, ${a.toFixed(3)})`;
}

export async function ensureTemplateFonts(jsonData) {
  if (typeof document === 'undefined') return;
  const families = new Set();
  for (const layer of jsonData?.layers || []) {
    const family = layer?.style?.fontFamily;
    if (family && typeof family === 'string') {
      families.add(family.trim());
    }
  }

  const missing = [...families].filter(
    (fam) => GOOGLE_FONT_MAP[fam] && !loadedFontFamilies.has(fam),
  );

  if (missing.length > 0) {
    const query = missing
      .map((fam) => `family=${GOOGLE_FONT_MAP[fam]}`)
      .join('&');
    const href = `https://fonts.googleapis.com/css2?${query}&display=swap`;
    if (!document.querySelector(`link[data-tx-poster-fonts="${href}"]`)) {
      const link = document.createElement('link');
      link.rel = 'stylesheet';
      link.href = href;
      link.dataset.txPosterFonts = href;
      document.head.appendChild(link);
    }
    missing.forEach((fam) => loadedFontFamilies.add(fam));
  }

  if (document.fonts && typeof document.fonts.ready?.then === 'function') {
    let timeoutId = null;
    try {
      const fontTask = Promise.allSettled([
        ...Array.from(families).map((fam) => document.fonts.load(`700 24px "${fam}"`)),
        document.fonts.ready,
      ]);
      const timeoutTask = new Promise((resolve) => {
        timeoutId = setTimeout(resolve, 1800);
      });
      await Promise.race([fontTask, timeoutTask]);
    } catch {
      // Fall back silently to system fonts if font loading is unavailable.
    } finally {
      if (timeoutId !== null) clearTimeout(timeoutId);
    }
  }
}

function isCrossOriginUrl(url) {
  if (typeof window === 'undefined' || !url) return false;
  if (url.startsWith('/') && !url.startsWith('//')) return false;
  try {
    return new URL(url, window.location.origin).origin !== window.location.origin;
  } catch {
    return false;
  }
}

function loadImageElement(url) {
  return new Promise((resolve) => {
    const img = new Image();
    if (isCrossOriginUrl(url)) {
      img.crossOrigin = 'anonymous';
    }
    img.decoding = 'sync';
    img.onload = async () => {
      try {
        if (typeof img.decode === 'function') {
          await img.decode();
        }
      } catch {
        // Proceed if decode() is unsupported or already complete.
      }
      resolve(img.naturalWidth > 0 && img.naturalHeight > 0 ? img : null);
    };
    img.onerror = () => resolve(null);
    img.src = url;
  });
}

async function loadImageViaFetch(url) {
  if (typeof fetch !== 'function' || typeof URL?.createObjectURL !== 'function') {
    return null;
  }
  try {
    const res = await fetch(url, { credentials: 'same-origin' });
    if (!res.ok) return null;
    const blob = await res.blob();
    if (typeof createImageBitmap === 'function') {
      try {
        const bitmap = await createImageBitmap(blob);
        if (bitmap?.width > 0 && bitmap?.height > 0) {
          return bitmap;
        }
      } catch {
        // Fall through to object URL Image fallback.
      }
    }
    const objUrl = URL.createObjectURL(blob);
    const img = await loadImageElement(objUrl);
    if (!img) {
      URL.revokeObjectURL(objUrl);
      return null;
    }
    return img;
  } catch {
    return null;
  }
}

function getImageDimensions(drawable) {
  if (!drawable) return { width: 0, height: 0 };
  const width = Number(drawable.naturalWidth || drawable.width || 0);
  const height = Number(drawable.naturalHeight || drawable.height || 0);
  return { width, height };
}

function loadImage(url) {
  if (!url) return Promise.resolve(null);
  if (imageCache.has(url)) {
    return imageCache.get(url);
  }

  const promise = (async () => {
    const img = await loadImageElement(url);
    if (img) return img;
    const fallback = await loadImageViaFetch(url);
    if (fallback) return fallback;
    imageCache.delete(url);
    return null;
  })();

  imageCache.set(url, promise);
  return promise;
}

export function getTemplateDefaultBackgroundUrl(template) {
  if (!template) return null;
  const jsonData = template.json_data || {};
  const width = Number(template.width || jsonData?.canvasSpec?.width || 1080);
  const height = Number(template.height || jsonData?.canvasSpec?.height || 1080);

  if (jsonData?.canvasSpec?.backgroundImageUrl) {
    return String(jsonData.canvasSpec.backgroundImageUrl);
  }

  const layers = normalizeLayers(jsonData);
  const bgLayer = layers.find(
    (l) => Number(l.type) === 1 && l.assetUrl && isFullCanvasBackdropLayer(l, width, height),
  );
  if (bgLayer?.assetUrl) {
    return String(bgLayer.assetUrl);
  }

  return template.thumbnail ? String(template.thumbnail) : null;
}

const VARIABLE_ALIASES = {
  '{{organizer_name}}': 'organizer_name',
  '{{organiser_name}}': 'organizer_name',
  '{{organizer}}': 'organizer_name',
  '{{tournament_name}}': 'tournament_name',
  '{{event_name}}': 'tournament_name',
  '{{series_name}}': 'tournament_name',
  '{{group_name}}': 'group_name',
  '{{group}}': 'group_name',
  '{{week_label}}': 'group_name',
  '{{team_rank}}': 'team_rank',
  '{{rank}}': 'team_rank',
  '{{slot}}': 'slot',
  '{{slot_num}}': 'slot',
  '{{slot_number}}': 'slot',
  '{{slot_no}}': 'slot',
  '{{team_name}}': 'team_name',
  '{{team}}': 'team_name',
  '{{teamname}}': 'team_name',
  '{{slot_team}}': 'team_name',
  '{{squad_name}}': 'team_name',
  '{{squad}}': 'team_name',
  '{{team_win}}': 'team_win',
  '{{wins}}': 'team_win',
  '{{wwcd}}': 'team_win',
  '{{team_points}}': 'team_points',
  '{{placement_points}}': 'team_points',
  '{{plc_pts}}': 'team_points',
  '{{team_kills}}': 'team_kills',
  '{{kill_points}}': 'team_kills',
  '{{kills}}': 'team_kills',
  '{{team_total_points}}': 'team_total_points',
  '{{total_points}}': 'team_total_points',
  '{{total}}': 'team_total_points',
};

function parseVariableToken(layer) {
  const candidates = [];
  if (layer?.variableKey && typeof layer.variableKey === 'string') {
    candidates.push(layer.variableKey);
  }
  if (typeof layer?.text === 'string' && layer.text.includes('{{')) {
    const inlineMatch = layer.text.match(/\{\{[^}]+\}\}/);
    if (inlineMatch) candidates.push(inlineMatch[0]);
  }

  for (const raw of candidates) {
    const normalized = raw.trim().toLowerCase().replace(/\s+/g, '');
    if (VARIABLE_ALIASES[normalized]) {
      return { canonical: VARIABLE_ALIASES[normalized], indexedRow: null };
    }

    // Handle indexed keys such as {{team_name_01}}, {{team_5}}, {{slot_12}}, {{slot_num_3}}.
    const indexed = normalized.match(/^\{\{([a-z_]+?)_?(\d+)\}\}$/);
    if (indexed) {
      const baseToken = `{{${indexed[1]}}}`;
      if (VARIABLE_ALIASES[baseToken]) {
        return {
          canonical: VARIABLE_ALIASES[baseToken],
          indexedRow: Number(indexed[2]),
        };
      }
    }
  }

  return null;
}

function extractRowIndexFromName(name) {
  if (!name || typeof name !== 'string') return null;
  const match = name.match(/#\s*(\d+)/);
  return match ? Number(match[1]) : null;
}

function extractLayerRowNumber(layer) {
  const parsed = parseVariableToken(layer);
  if (parsed?.indexedRow !== null && parsed?.indexedRow !== undefined) {
    return parsed.indexedRow;
  }
  return extractRowIndexFromName(layer?.name);
}

function normalizeLayers(jsonData) {
  const layers = Array.isArray(jsonData?.layers) ? jsonData.layers : [];
  return [...layers]
    .filter((l) => l && l.isVisible !== false)
    .sort((a, b) => Number(a.zIndex ?? 0) - Number(b.zIndex ?? 0));
}

function getRowCanonicalKeys(categoryType) {
  if (categoryType === 'slot_list') {
    return ['slot', 'team_name'];
  }
  return ['team_rank', 'team_name', 'team_win', 'team_points', 'team_kills', 'team_total_points'];
}

export function detectRowCapacity(jsonData, categoryType = 'leaderboard') {
  const layers = Array.isArray(jsonData?.layers) ? jsonData.layers : [];
  const rowKeys = getRowCanonicalKeys(categoryType);
  const keyCounts = new Map();
  let maxNamedIndex = 0;

  for (const layer of layers) {
    const parsed = parseVariableToken(layer);
    if (!parsed || !rowKeys.includes(parsed.canonical)) continue;
    keyCounts.set(parsed.canonical, (keyCounts.get(parsed.canonical) || 0) + 1);
    const idx = extractLayerRowNumber(layer);
    if (idx !== null && idx > maxNamedIndex) maxNamedIndex = idx;
  }

  if (maxNamedIndex > 0) return maxNamedIndex;
  const values = [...keyCounts.values()];
  return values.length > 0 ? Math.max(...values) : 0;
}

export function extractTemplateDefaults(jsonData) {
  const defaults = {
    organizerName: '',
    tournamentName: '',
    groupName: '',
  };
  for (const layer of jsonData?.layers || []) {
    const parsed = parseVariableToken(layer);
    if (!parsed) continue;
    if (parsed.canonical === 'organizer_name' && !defaults.organizerName) {
      defaults.organizerName = String(layer.text || '');
    } else if (parsed.canonical === 'tournament_name' && !defaults.tournamentName) {
      defaults.tournamentName = String(layer.text || '');
    } else if (parsed.canonical === 'group_name' && !defaults.groupName) {
      defaults.groupName = String(layer.text || '');
    }
  }
  return defaults;
}

function buildLayerRowIndexMap(layers, categoryType) {
  const rowKeys = getRowCanonicalKeys(categoryType);
  const byKey = new Map();
  for (const layer of layers) {
    const parsed = parseVariableToken(layer);
    if (!parsed || !rowKeys.includes(parsed.canonical)) continue;
    if (!byKey.has(parsed.canonical)) byKey.set(parsed.canonical, []);
    byKey.get(parsed.canonical).push(layer);
  }

  const indexMap = new Map();
  for (const [, list] of byKey.entries()) {
    const sorted = [...list].sort((a, b) => {
      const ia = extractLayerRowNumber(a);
      const ib = extractLayerRowNumber(b);
      if (ia !== null && ib !== null) return ia - ib;
      if (Number(a.y) !== Number(b.y)) return Number(a.y) - Number(b.y);
      return Number(a.x) - Number(b.x);
    });
    const minNamed = sorted
      .map((l) => extractLayerRowNumber(l))
      .filter((n) => n !== null)
      .reduce((min, n) => Math.min(min, n), Infinity);
    const baseOffset = minNamed === 0 ? 0 : 1;

    sorted.forEach((layer, idx) => {
      const namedIdx = extractLayerRowNumber(layer);
      indexMap.set(layer, namedIdx !== null ? Math.max(0, namedIdx - baseOffset) : idx);
    });
  }
  return indexMap;
}

function buildSlotLookup(rows, categoryType, rowOffset, capacity) {
  if (categoryType !== 'slot_list' || !Array.isArray(rows) || rows.length === 0 || !capacity) {
    return null;
  }

  const map = new Map();
  for (const row of rows) {
    const slotNum = Number(row?.slot);
    if (!Number.isInteger(slotNum) || slotNum < 1) return null;
    const relativeIdx = slotNum - 1 - rowOffset;
    if (relativeIdx < 0 || relativeIdx >= capacity) return null;
    if (map.has(relativeIdx)) return null;
    map.set(relativeIdx, row);
  }
  return map;
}

function padTwo(val) {
  const num = Number(val);
  if (!Number.isFinite(num)) return String(val ?? '');
  return num >= 0 && num < 10 ? `0${num}` : String(num);
}

function resolveTextValue(layer, rowIndexMap, slotLookup, data, options) {
  const parsed = parseVariableToken(layer);
  if (!parsed) return String(layer?.text ?? '');

  if (parsed.canonical === 'organizer_name') {
    return options.organizerName || data.organizerName || String(layer.text ?? '');
  }
  if (parsed.canonical === 'tournament_name') {
    return options.tournamentName || data.tournamentName || String(layer.text ?? '');
  }
  if (parsed.canonical === 'group_name') {
    return options.groupName || data.groupName || String(layer.text ?? '');
  }

  const rowPos = rowIndexMap.get(layer);
  const rows = Array.isArray(data.rows) ? data.rows : [];
  const row = rowPos !== undefined
    ? (slotLookup ? slotLookup.get(rowPos) : rows[rowPos])
    : null;

  if (!row) {
    if (options.blankEmptyRows !== false) {
      return '';
    }
    return String(layer?.text ?? '');
  }

  switch (parsed.canonical) {
    case 'team_rank':
      return padTwo(row.rank ?? (rowPos + (options.rowOffset || 0) + 1));
    case 'slot':
      return padTwo(row.slot ?? (rowPos + (options.rowOffset || 0) + 1));
    case 'team_name':
      return String(row.team_name ?? row.name ?? row.team?.name ?? row.short_name ?? '');
    case 'team_win':
      return padTwo(row.wins ?? 0);
    case 'team_points':
      return String(row.placement_points ?? 0);
    case 'team_kills':
      return String(row.kill_points ?? row.kills ?? 0);
    case 'team_total_points':
      return String(row.points ?? row.total_points ?? 0);
    default:
      return String(layer?.text ?? '');
  }
}

function drawRoundedRectPath(ctx, x, y, width, height, radius) {
  const r = Math.max(0, Math.min(Number(radius || 0), width / 2, height / 2));
  ctx.beginPath();
  ctx.moveTo(x + r, y);
  ctx.lineTo(x + width - r, y);
  ctx.quadraticCurveTo(x + width, y, x + width, y + r);
  ctx.lineTo(x + width, y + height - r);
  ctx.quadraticCurveTo(x + width, y + height, x + width - r, y + height);
  ctx.lineTo(x + r, y + height);
  ctx.quadraticCurveTo(x, y + height, x, y + height - r);
  ctx.lineTo(x, y + r);
  ctx.quadraticCurveTo(x, y, x + r, y);
  ctx.closePath();
}

function drawImageFitted(ctx, img, x, y, width, height, fitMode = 1, forceCover = false) {
  const { width: imgW, height: imgH } = getImageDimensions(img);
  if (!imgW || !imgH) return;

  ctx.save();
  ctx.beginPath();
  ctx.rect(x, y, width, height);
  ctx.clip();

  if (!forceCover && Number(fitMode) === 0) {
    ctx.drawImage(img, x, y, width, height);
    ctx.restore();
    return;
  }

  const imgRatio = imgW / imgH;
  const boxRatio = width / height;
  let drawW = width;
  let drawH = height;
  let drawX = x;
  let drawY = y;

  if (imgRatio > boxRatio) {
    drawH = height;
    drawW = height * imgRatio;
    drawX = x - (drawW - width) / 2;
  } else {
    drawW = width;
    drawH = width / imgRatio;
    drawY = y - (drawH - height) / 2;
  }

  ctx.drawImage(img, drawX, drawY, drawW, drawH);
  ctx.restore();
}

function drawShapeLayer(ctx, layer) {
  const x = Number(layer.x || 0);
  const y = Number(layer.y || 0);
  const w = Number(layer.width || 0);
  const h = Number(layer.height || 0);
  const style = layer.style || {};
  const radius = Number(style.borderRadius ?? 0);

  if (w <= 0 || h <= 0) return;

  ctx.save();
  drawRoundedRectPath(ctx, x, y, w, h, radius);

  if (style.fillColorHex !== undefined && style.fillColorHex !== null) {
    ctx.fillStyle = argbToCssColor(style.fillColorHex);
    ctx.fill();
  }

  const borderWidth = Number(style.borderWidth ?? style.strokeWidth ?? 0);
  const borderColor = style.borderColorHex ?? style.strokeColorHex;
  if (borderWidth > 0 && borderColor !== undefined && borderColor !== null) {
    ctx.strokeStyle = argbToCssColor(borderColor);
    ctx.lineWidth = borderWidth;
    ctx.stroke();
  }

  ctx.restore();
}

function normalizeFontWeight(raw) {
  const w = Number(raw);
  if (!Number.isFinite(w) || w <= 0) return 700;
  if (w > 900) return 900;
  if (w < 100) return 400;
  return Math.round(w / 100) * 100;
}

function buildFontString(weight, size, family) {
  const safeFamily = family ? `"${family}", sans-serif` : 'Montserrat, sans-serif';
  return `${weight} ${size}px ${safeFamily}`;
}

function drawSpacedText(ctx, text, x, y, letterSpacing, strokeFirst = false) {
  if (!letterSpacing || Math.abs(letterSpacing) < 0.05) {
    if (strokeFirst) ctx.strokeText(text, x, y);
    else ctx.fillText(text, x, y);
    return;
  }

  const chars = [...text];
  const widths = chars.map((ch) => ctx.measureText(ch).width);
  const totalWidth = widths.reduce((sum, w) => sum + w, 0) + letterSpacing * (chars.length - 1);

  let cursorX = x;
  if (ctx.textAlign === 'center') cursorX = x - totalWidth / 2;
  else if (ctx.textAlign === 'right') cursorX = x - totalWidth;

  const prevAlign = ctx.textAlign;
  ctx.textAlign = 'left';
  chars.forEach((ch, idx) => {
    if (strokeFirst) ctx.strokeText(ch, cursorX, y);
    else ctx.fillText(ch, cursorX, y);
    cursorX += widths[idx] + letterSpacing;
  });
  ctx.textAlign = prevAlign;
}

function measureWithSpacing(ctx, text, letterSpacing) {
  const base = ctx.measureText(text).width;
  if (!letterSpacing || text.length <= 1) return base;
  return base + letterSpacing * (text.length - 1);
}

function drawTextLayer(ctx, layer, text) {
  if (!text) return;
  const x = Number(layer.x || 0);
  const y = Number(layer.y || 0);
  const w = Number(layer.width || 0);
  const h = Number(layer.height || 0);
  const style = layer.style || {};

  const weight = normalizeFontWeight(style.fontWeightValue);
  const family = style.fontFamily || 'Montserrat';
  let fontSize = Number(style.fontSize || 16);
  const letterSpacing = Number(style.letterSpacing || 0);
  const alignCode = Number(style.textAlign ?? 0);
  const textAlign = alignCode === 2 ? 'center' : (alignCode === 1 ? 'right' : 'left');

  ctx.save();
  ctx.font = buildFontString(weight, fontSize, family);
  ctx.textBaseline = 'middle';
  ctx.textAlign = textAlign;

  // Shrink font smoothly so long team names or event titles never overflow their box.
  if (w > 10) {
    let measured = measureWithSpacing(ctx, text, letterSpacing);
    const minSize = Math.max(9, fontSize * 0.52);
    while (measured > w && fontSize > minSize) {
      fontSize -= 0.75;
      ctx.font = buildFontString(weight, fontSize, family);
      measured = measureWithSpacing(ctx, text, letterSpacing);
    }
  }

  let anchorX = x;
  if (textAlign === 'center') anchorX = x + w / 2;
  else if (textAlign === 'right') anchorX = x + w;
  const anchorY = y + h / 2;

  if (style.shadowColorHex !== undefined && Number(style.shadowBlurRadius ?? 0) > 0) {
    ctx.shadowColor = argbToCssColor(style.shadowColorHex);
    ctx.shadowBlur = Number(style.shadowBlurRadius || 0);
    ctx.shadowOffsetX = Number(style.shadowDx || 0);
    ctx.shadowOffsetY = Number(style.shadowDy || 0);
  }

  const strokeWidth = Number(style.textStrokeWidth || 0);
  if (strokeWidth > 0 && style.textStrokeColorHex !== undefined) {
    ctx.strokeStyle = argbToCssColor(style.textStrokeColorHex);
    ctx.lineWidth = strokeWidth;
    ctx.lineJoin = 'round';
    drawSpacedText(ctx, text, anchorX, anchorY, letterSpacing, true);
  }

  ctx.fillStyle = argbToCssColor(style.textColorHex, '#ffffff');
  drawSpacedText(ctx, text, anchorX, anchorY, letterSpacing, false);
  ctx.restore();
}

function isFullCanvasBackdropLayer(layer, width, height) {
  return (
    Number(layer.x || 0) <= 4
    && Number(layer.y || 0) <= 4
    && Number(layer.width || 0) >= width - 8
    && Number(layer.height || 0) >= height - 8
  );
}

export async function renderTemplateToCanvas(canvas, template, data = {}, options = {}) {
  if (!canvas || !template) return { missingAssets: [], skipped: true };
  const jsonData = template.json_data || {};
  const width = Number(template.width || jsonData?.canvasSpec?.width || 1080);
  const height = Number(template.height || jsonData?.canvasSpec?.height || 1080);
  const isStale = () => typeof options.shouldCancel === 'function' && options.shouldCancel();

  await ensureTemplateFonts(jsonData);
  if (isStale()) return { missingAssets: [], skipped: true };

  const layers = normalizeLayers(jsonData);
  const categoryType = template.category_type || options.categoryType || 'leaderboard';
  const rowIndexMap = buildLayerRowIndexMap(layers, categoryType);
  const rowCapacity = detectRowCapacity(jsonData, categoryType);
  const slotLookup = buildSlotLookup(data.rows, categoryType, options.rowOffset || 0, rowCapacity);
  const overrideBgUrl = options.backgroundOverride || null;
  const defaultBgUrl = getTemplateDefaultBackgroundUrl(template);
  const specBgUrl = jsonData?.canvasSpec?.backgroundImageUrl || null;
  const hasFullImageLayer = layers.some((l) => Number(l.type) === 1 && l.assetUrl && isFullCanvasBackdropLayer(l, width, height));

  // Preload all needed images in parallel before touching the visible canvas.
  const urlsToLoad = new Set();
  if (overrideBgUrl) urlsToLoad.add(overrideBgUrl);
  if (specBgUrl) urlsToLoad.add(specBgUrl);
  if (!hasFullImageLayer && !specBgUrl && defaultBgUrl) urlsToLoad.add(defaultBgUrl);
  for (const layer of layers) {
    if (Number(layer.type) === 1 && layer.assetUrl) {
      urlsToLoad.add(layer.assetUrl);
    }
  }
  const loadedEntries = await Promise.all(
    [...urlsToLoad].map(async (url) => [url, await loadImage(url)]),
  );
  if (isStale()) return { missingAssets: [], skipped: true };

  const loadedMap = new Map(loadedEntries);
  const missingAssets = [];
  for (const [url, img] of loadedMap.entries()) {
    if (!img) missingAssets.push(url);
  }

  // Render onto an offscreen canvas first so async loads never clear or flicker the preview.
  const buffer = document.createElement('canvas');
  buffer.width = width;
  buffer.height = height;
  const ctx = buffer.getContext('2d');
  if (!ctx) return { missingAssets, skipped: true };

  ctx.imageSmoothingEnabled = true;
  ctx.imageSmoothingQuality = 'high';

  // Fill solid base canvas color from template spec.
  ctx.clearRect(0, 0, width, height);
  ctx.fillStyle = argbToCssColor(jsonData?.canvasSpec?.backgroundColorHex, '#0c0c14');
  ctx.fillRect(0, 0, width, height);

  let backgroundOverrideDrawn = false;
  if (overrideBgUrl) {
    const bgImg = loadedMap.get(overrideBgUrl);
    if (bgImg) {
      drawImageFitted(ctx, bgImg, 0, 0, width, height, 1, true);
      backgroundOverrideDrawn = true;
    }
  } else if (specBgUrl && !hasFullImageLayer) {
    const specImg = loadedMap.get(specBgUrl);
    if (specImg) {
      drawImageFitted(ctx, specImg, 0, 0, width, height, 1, true);
    }
  } else if (!hasFullImageLayer && defaultBgUrl) {
    const fallbackImg = loadedMap.get(defaultBgUrl);
    if (fallbackImg) {
      drawImageFitted(ctx, fallbackImg, 0, 0, width, height, 1, true);
    }
  }

  for (const layer of layers) {
    const type = Number(layer.type);
    const isBackdrop = isFullCanvasBackdropLayer(layer, width, height);

    if (backgroundOverrideDrawn && isBackdrop && (type === 1 || type === 3) && Number(layer.zIndex ?? 0) === 0) {
      // Keep the user-selected background visible instead of covering it with the default backdrop.
      continue;
    }

    if (type === 1) {
      const img = loadedMap.get(layer.assetUrl);
      if (img) {
        drawImageFitted(
          ctx,
          img,
          Number(layer.x || 0),
          Number(layer.y || 0),
          Number(layer.width || width),
          Number(layer.height || height),
          layer.imageFit ?? 1,
          isBackdrop,
        );
      }
      continue;
    }

    if (type === 3) {
      drawShapeLayer(ctx, layer);
      continue;
    }

    if (type === 0) {
      const text = resolveTextValue(layer, rowIndexMap, slotLookup, data, options);
      drawTextLayer(ctx, layer, text);
    }
  }

  if (isStale()) return { missingAssets, skipped: true };

  canvas.width = width;
  canvas.height = height;
  const targetCtx = canvas.getContext('2d');
  if (targetCtx) {
    targetCtx.clearRect(0, 0, width, height);
    targetCtx.drawImage(buffer, 0, 0);
  }

  return { missingAssets, skipped: false };
}

export function downloadCanvasAsPng(canvas, filename = 'tournax-poster.png') {
  return new Promise((resolve, reject) => {
    if (!canvas) {
      reject(new Error('Canvas is not ready.'));
      return;
    }
    canvas.toBlob((blob) => {
      if (!blob) {
        reject(new Error('Unable to export PNG image.'));
        return;
      }
      const url = URL.createObjectURL(blob);
      const anchor = document.createElement('a');
      anchor.href = url;
      anchor.download = filename.endsWith('.png') ? filename : `${filename}.png`;
      document.body.appendChild(anchor);
      anchor.click();
      document.body.removeChild(anchor);
      setTimeout(() => URL.revokeObjectURL(url), 1000);
      resolve();
    }, 'image/png');
  });
}

