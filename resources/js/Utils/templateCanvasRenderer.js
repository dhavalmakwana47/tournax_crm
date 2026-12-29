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
    try {
      await Promise.allSettled(
        [...families].map((fam) => document.fonts.load(`700 24px "${fam}"`)),
      );
      await document.fonts.ready;
    } catch {
      // Fall back silently to system fonts if font loading is unavailable.
    }
  }
}

function loadImage(url) {
  if (!url) return Promise.resolve(null);
  if (imageCache.has(url)) {
    return imageCache.get(url);
  }

  const promise = new Promise((resolve) => {
    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.onload = () => resolve(img);
    img.onerror = () => {
      imageCache.delete(url);
      resolve(null);
    };
    img.src = url;
  });

  imageCache.set(url, promise);
  return promise;
}

function extractRowIndexFromName(name) {
  if (!name || typeof name !== 'string') return null;
  const match = name.match(/#\s*(\d+)/);
  return match ? Number(match[1]) : null;
}

function normalizeLayers(jsonData) {
  const layers = Array.isArray(jsonData?.layers) ? jsonData.layers : [];
  return [...layers]
    .filter((l) => l && l.isVisible !== false)
    .sort((a, b) => Number(a.zIndex ?? 0) - Number(b.zIndex ?? 0));
}

function getRowVariableKeys(categoryType) {
  if (categoryType === 'slot_list') {
    return ['{{slot}}', '{{slot_num}}', '{{team_name}}'];
  }
  return [
    '{{team_rank}}',
    '{{team_name}}',
    '{{team_win}}',
    '{{team_points}}',
    '{{team_kills}}',
    '{{team_total_points}}',
  ];
}

export function detectRowCapacity(jsonData, categoryType = 'leaderboard') {
  const layers = Array.isArray(jsonData?.layers) ? jsonData.layers : [];
  const rowKeys = getRowVariableKeys(categoryType);
  const keyCounts = new Map();
  let maxNamedIndex = 0;

  for (const layer of layers) {
    const key = layer?.variableKey;
    if (!key || !rowKeys.includes(key)) continue;
    keyCounts.set(key, (keyCounts.get(key) || 0) + 1);
    const idx = extractRowIndexFromName(layer?.name);
    if (idx && idx > maxNamedIndex) maxNamedIndex = idx;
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
    const key = layer?.variableKey;
    if (key === '{{organizer_name}}' && !defaults.organizerName) {
      defaults.organizerName = String(layer.text || '');
    } else if (key === '{{tournament_name}}' && !defaults.tournamentName) {
      defaults.tournamentName = String(layer.text || '');
    } else if (key === '{{group_name}}' && !defaults.groupName) {
      defaults.groupName = String(layer.text || '');
    }
  }
  return defaults;
}

function buildLayerRowIndexMap(layers, categoryType) {
  const rowKeys = getRowVariableKeys(categoryType);
  const byKey = new Map();
  for (const layer of layers) {
    const key = layer?.variableKey;
    if (!key || !rowKeys.includes(key)) continue;
    if (!byKey.has(key)) byKey.set(key, []);
    byKey.get(key).push(layer);
  }

  const indexMap = new Map();
  for (const [, list] of byKey.entries()) {
    const sorted = [...list].sort((a, b) => {
      const ia = extractRowIndexFromName(a.name);
      const ib = extractRowIndexFromName(b.name);
      if (ia !== null && ib !== null) return ia - ib;
      if (Number(a.y) !== Number(b.y)) return Number(a.y) - Number(b.y);
      return Number(a.x) - Number(b.x);
    });
    sorted.forEach((layer, idx) => {
      const namedIdx = extractRowIndexFromName(layer.name);
      indexMap.set(layer.id || `${layer.variableKey}-${idx}`, namedIdx ? namedIdx - 1 : idx);
    });
  }
  return indexMap;
}

function padTwo(val) {
  const num = Number(val);
  if (!Number.isFinite(num)) return String(val ?? '');
  return num >= 0 && num < 10 ? `0${num}` : String(num);
}

function resolveTextValue(layer, rowIndexMap, data, options) {
  const key = layer?.variableKey;
  if (!key) return String(layer?.text ?? '');

  if (key === '{{organizer_name}}') {
    return options.organizerName || data.organizerName || String(layer.text ?? '');
  }
  if (key === '{{tournament_name}}') {
    return options.tournamentName || data.tournamentName || String(layer.text ?? '');
  }
  if (key === '{{group_name}}') {
    return options.groupName || data.groupName || String(layer.text ?? '');
  }

  const layerKey = layer.id || `${layer.variableKey}-0`;
  const rowPos = rowIndexMap.get(layerKey);
  const rows = Array.isArray(data.rows) ? data.rows : [];
  const row = rowPos !== undefined ? rows[rowPos] : null;

  if (!row) {
    if (options.blankEmptyRows !== false) {
      return '';
    }
    return String(layer?.text ?? '');
  }

  switch (key) {
    case '{{team_rank}}':
      return padTwo(row.rank ?? (rowPos + (options.rowOffset || 0) + 1));
    case '{{slot}}':
    case '{{slot_num}}':
      return padTwo(row.slot ?? (rowPos + (options.rowOffset || 0) + 1));
    case '{{team_name}}':
      return String(row.team_name ?? row.name ?? '');
    case '{{team_win}}':
      return padTwo(row.wins ?? 0);
    case '{{team_points}}':
      return String(row.placement_points ?? 0);
    case '{{team_kills}}':
      return String(row.kill_points ?? row.kills ?? 0);
    case '{{team_total_points}}':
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
  if (!img || !img.naturalWidth || !img.naturalHeight) return;

  ctx.save();
  ctx.beginPath();
  ctx.rect(x, y, width, height);
  ctx.clip();

  if (!forceCover && Number(fitMode) === 0) {
    ctx.drawImage(img, x, y, width, height);
    ctx.restore();
    return;
  }

  const imgRatio = img.naturalWidth / img.naturalHeight;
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
  if (!canvas || !template) return;
  const jsonData = template.json_data || {};
  const width = Number(template.width || jsonData?.canvasSpec?.width || 1080);
  const height = Number(template.height || jsonData?.canvasSpec?.height || 1080);

  canvas.width = width;
  canvas.height = height;
  const ctx = canvas.getContext('2d');
  if (!ctx) return;

  await ensureTemplateFonts(jsonData);

  const layers = normalizeLayers(jsonData);
  const categoryType = template.category_type || options.categoryType || 'leaderboard';
  const rowIndexMap = buildLayerRowIndexMap(layers, categoryType);
  const overrideBgUrl = options.backgroundOverride || null;
  const specBgUrl = jsonData?.canvasSpec?.backgroundImageUrl || null;

  // Fill solid base canvas color from template spec.
  ctx.clearRect(0, 0, width, height);
  ctx.fillStyle = argbToCssColor(jsonData?.canvasSpec?.backgroundColorHex, '#0c0c14');
  ctx.fillRect(0, 0, width, height);

  // Preload all needed images in parallel.
  const urlsToLoad = new Set();
  if (overrideBgUrl) urlsToLoad.add(overrideBgUrl);
  if (specBgUrl) urlsToLoad.add(specBgUrl);
  for (const layer of layers) {
    if (Number(layer.type) === 1 && layer.assetUrl) {
      urlsToLoad.add(layer.assetUrl);
    }
  }
  const loadedEntries = await Promise.all(
    [...urlsToLoad].map(async (url) => [url, await loadImage(url)]),
  );
  const loadedMap = new Map(loadedEntries);

  let backgroundOverrideDrawn = false;
  if (overrideBgUrl) {
    const bgImg = loadedMap.get(overrideBgUrl);
    if (bgImg) {
      drawImageFitted(ctx, bgImg, 0, 0, width, height, 1, true);
      backgroundOverrideDrawn = true;
    }
  } else if (specBgUrl && !layers.some((l) => Number(l.type) === 1 && isFullCanvasBackdropLayer(l, width, height))) {
    const specImg = loadedMap.get(specBgUrl);
    if (specImg) {
      drawImageFitted(ctx, specImg, 0, 0, width, height, 1, true);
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
      const text = resolveTextValue(layer, rowIndexMap, data, options);
      drawTextLayer(ctx, layer, text);
    }
  }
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

