(function () {
    function family(style) {
        var name = (style && style.font) || 'Bebas Neue';
        return '"' + String(name).replace(/"/g, '') + '", Arial, sans-serif';
    }

    function font(style, size) {
        var italic = style && style.italic ? 'italic ' : '';
        var weight = style && style.bold ? '700 ' : '400 ';
        return italic + weight + size + 'px ' + family(style);
    }

    function align(style) {
        var value = style && style.align;
        return value === 'center' || value === 'right' ? value : 'left';
    }

    function color(style, fallback) {
        var value = style && style.color;
        return /^#[0-9a-fA-F]{6}$/.test(value) ? value : (fallback || '#f5c400');
    }

    function size(style, fallback, max) {
        var value = Number(style && style.size);
        return value >= 16 && value <= (max || 200) ? value : fallback;
    }

    function load(style, text) {
        if (!style || !style.fontUrl || !style.font || typeof FontFace === 'undefined') {
            return style && style.font ? document.fonts.load(font(style, 48), text).catch(function () {}) : document.fonts.ready;
        }
        var face = new FontFace(style.font, 'url("' + String(style.fontUrl).replace(/"/g, '') + '")');
        return face.load().then(function (loaded) {
            document.fonts.add(loaded);
        }).catch(function () {
        }).then(function () {
            return document.fonts.ready;
        });
    }

    function lineLeft(x, width, textAlign) {
        if (textAlign === 'center') {
            return x - width / 2;
        }
        if (textAlign === 'right') {
            return x - width;
        }
        return x;
    }

    function outlineWidth(style, paintSize) {
        return Number(style.outlineWidth) || Math.max(2, paintSize * 0.065);
    }

    function paintGlyph(ctx, text, x, y, style, paintSize, baselineOffset = 0) {
        ctx.save();
        if (style && style.italic) {
            ctx.translate(x, y);
            ctx.transform(1, 0, -0.22, 1, 0, 0);
            x = 0;
            y = 0;
        }
        y += baselineOffset;
        var outline = style && style.outlineColor;
        if (/^#[0-9a-fA-F]{6}$/.test(outline)) {
            ctx.lineJoin = 'round';
            ctx.lineWidth = (style.bold ? Math.max(1.2, paintSize * 0.05) : 0) + outlineWidth(style, paintSize);
            ctx.strokeStyle = outline;
            ctx.strokeText(text, x, y);
        }
        if (style && style.bold) {
            ctx.lineJoin = 'round';
            ctx.miterLimit = 2;
            ctx.lineWidth = Math.max(1.2, paintSize * 0.05);
            ctx.strokeStyle = color(style);
            ctx.strokeText(text, x, y);
        }
        ctx.fillText(text, x, y);
        ctx.restore();
    }

    function drawLines(ctx, lines, x, y, style, paintSize, lineGap) {
        var textAlign = align(style);
        var gap = lineGap || 1.15;
        ctx.textAlign = textAlign;
        // The canvas top baseline varies by browser. Place the alphabetic
        // baseline at the font's ascent to preserve the WebKit positions.
        ctx.textBaseline = 'alphabetic';
        ctx.fillStyle = color(style);
        ctx.font = font(style, paintSize);
        var ascent = ctx.measureText('H').fontBoundingBoxAscent;
        if (!Number.isFinite(ascent)) {
            ctx.textBaseline = 'top';
            ascent = 0;
        }
        var widest = 0;
        lines.forEach(function (line) {
            line = style && style.uppercase ? String(line).toUpperCase() : String(line);
            widest = Math.max(widest, ctx.measureText(line).width);
        });
        var origin = x;
        if (textAlign === 'center') {
            origin = x + widest / 2;
        } else if (textAlign === 'right') {
            origin = x + widest;
        }
        lines.forEach(function (line) {
            line = style && style.uppercase ? String(line).toUpperCase() : String(line);
            paintGlyph(ctx, line, origin, y, style, paintSize, ascent);
            var width = ctx.measureText(line).width;
            if (style && style.underline) {
                ctx.fillRect(lineLeft(origin, width, textAlign), y + paintSize * 0.92, width, Math.max(2, paintSize * 0.06));
            }
            y += paintSize * gap;
        });
        return {
            widest: widest,
            height: Math.max(paintSize, lines.length * paintSize * gap)
        };
    }

    function maxWidth(canvasWidth, x, textAlign) {
        if (textAlign === 'center') {
            return Math.max(2 * Math.min(x, canvasWidth - x) - 24, 40);
        }
        if (textAlign === 'right') {
            return Math.max(x - 24, 40);
        }
        return Math.max(canvasWidth - x - 24, 40);
    }

    function titleLeftX(ctx, text, style, paintSize, x) {
        var width = Math.max.apply(null, String(text || '').split('\n').map(function (line) {
            return textWidth(ctx, line, style, paintSize);
        }));
        var textAlign = align(style);
        if (textAlign === 'center') {
            return Number(x) - width / 2;
        }
        if (textAlign === 'right') {
            return Number(x) - width;
        }
        return Number(x);
    }

    function drawTitle(ctx, text, style, paintSize) {
        var drawStyle = {};
        Object.keys(style || {}).forEach(function (key) {
            drawStyle[key] = style[key];
        });
        drawStyle.align = 'left';
        var lines = String(text || '').split('\n');
        var height = paintSize * 1.15;
        var widest = 0;
        lines.forEach(function (line, index) {
            var left = titleLeftX(ctx, line, style, paintSize, Number(style && style.x) || 0);
            var result = drawLines(ctx, [line], left, (Number(style && style.y) || 0) + index * height, drawStyle, paintSize);
            widest = Math.max(widest, result.widest);
        });
        return { widest: widest, height: lines.length * height };
    }

    function textWidth(ctx, text, style, paintSize) {
        var line = style && style.uppercase ? String(text || '').toUpperCase() : String(text || '');
        ctx.font = font(style, paintSize);
        return ctx.measureText(line).width;
    }

    function numberWidth(ctx, number, style, paintSize, withHash, mark) {
        var prefix = 0;
        if (mark && mark.complete && mark.naturalWidth > 0) {
            var box = Math.max(12, paintSize * 0.92);
            prefix = box + paintSize * 0.12;
        }
        var label = (!mark || !mark.complete || mark.naturalWidth <= 0) && withHash ? '#' + number : String(number);
        return prefix + textWidth(ctx, label, style, paintSize);
    }

    function numberColumnWidth(ctx, numbers, style, paintSize, withHash, mark) {
        var widest = numberWidth(ctx, '10', style, paintSize, withHash, mark);
        (numbers || []).forEach(function (number) {
            if (number === '' || number === null || number === undefined) {
                return;
            }
            widest = Math.max(widest, numberWidth(ctx, String(number), style, paintSize, withHash, mark));
        });
        return widest;
    }

    function alignedNumberX(x, width, columnWidth, style) {
        var col = Number(columnWidth) || 0;
        if (col <= width) {
            return Number(x);
        }
        var textAlign = align(style);
        if (textAlign === 'right') {
            return Number(x) + col - width;
        }
        if (textAlign === 'center') {
            return Number(x) + (col - width) / 2;
        }
        return Number(x);
    }

    function lineupCaptainGap(ctx, captainStyle, nameStyle, nameSize) {
        if (Number.isFinite(captainStyle.nameGap)) {
            return captainStyle.nameGap;
        }
        // Use the same reference text for old absolute positions in every locale.
        var referenceWidth = textWidth(ctx, 'Spieler Eins', nameStyle, nameSize);
        var referenceRight = lineLeft(nameStyle.x, referenceWidth, align(nameStyle)) + referenceWidth;
        var legacyGap = captainStyle.x - referenceRight;
        return legacyGap >= 4 ? legacyGap : Math.max(4, Math.round(nameSize * 0.2));
    }

    function drawNumber(ctx, number, x, y, style, paintSize, withHash, mark, columnWidth) {
        var prefix = 0;
        var box = 0;
        if (mark && mark.complete && mark.naturalWidth > 0) {
            box = Math.max(12, paintSize * 0.92);
            prefix = box + paintSize * 0.12;
        }
        var label = (!mark || !mark.complete || mark.naturalWidth <= 0) && withHash ? '#' + number : String(number);
        var totalWidth = prefix + textWidth(ctx, label, style, paintSize);
        var drawX = alignedNumberX(x, totalWidth, columnWidth, style);
        if (box) {
            ctx.drawImage(mark, drawX, y + (paintSize - box) / 2, box, box);
        }
        var leftStyle = {};
        Object.keys(style || {}).forEach(function (key) {
            leftStyle[key] = style[key];
        });
        leftStyle.align = 'left';
        var drawn = drawLines(ctx, [label], drawX + prefix, y, leftStyle, paintSize);
        return {
            widest: Number(columnWidth) > 0 ? Number(columnWidth) : prefix + drawn.widest,
            height: Math.max(drawn.height, paintSize),
            x: drawX,
            width: prefix + drawn.widest
        };
    }

    function drawCaptain(ctx, x, y, style, paintSize, mark) {
        var radius = Math.max(8, paintSize * 0.52);
        var cx = x + radius;
        var cy = y + radius;
        var box = radius * 2;
        if (mark && mark.complete && mark.naturalWidth > 0) {
            ctx.drawImage(mark, x, y, box, box);
            return {
                width: box,
                height: box
            };
        }
        ctx.save();
        ctx.strokeStyle = color(style);
        ctx.fillStyle = color(style);
        ctx.lineWidth = Math.max(2, paintSize * 0.08);
        ctx.beginPath();
        ctx.arc(cx, cy, radius, 0, Math.PI * 2);
        ctx.stroke();
        var letterSize = paintSize * 0.72;
        ctx.font = font(style, letterSize);
        ctx.textAlign = 'center';
        ctx.textBaseline = 'alphabetic';
        var metrics = ctx.measureText('C');
        var ascent = metrics.actualBoundingBoxAscent;
        var descent = metrics.actualBoundingBoxDescent;
        var textY = (typeof ascent === 'number' && typeof descent === 'number')
            ? cy + (ascent - descent) / 2
            : cy + letterSize * 0.35;
        paintGlyph(ctx, 'C', cx, textY, style, letterSize);
        if (style && style.underline) {
            var letterWidth = metrics.width;
            ctx.fillRect(cx - letterWidth / 2, cy + radius * 0.42, letterWidth, Math.max(2, paintSize * 0.06));
        }
        ctx.restore();
        return {
            width: box,
            height: box
        };
    }

    function lineupRowStep(nameSize, numberSize, captainSize, showNumbers, spacing) {
        return Math.max(nameSize, showNumbers ? numberSize : 0, captainSize) * 1.15 * spacing / 100;
    }

    function lineupNumberX(numberX, nameX, offset, canvasWidth) {
        if (!offset) {
            return numberX;
        }
        if (numberX > nameX) {
            return Math.max(nameX, Math.min(canvasWidth, numberX + offset));
        }
        return Math.min(nameX, Math.max(0, numberX - offset));
    }

    function drawLineupName(ctx, name, x, y, style, paintSize) {
        var width = textWidth(ctx, name, style, paintSize);
        var left = lineLeft(x, width, align(style));
        var drawn = drawLines(ctx, [name], left, y, style, paintSize);
        drawn.x = left;
        return drawn;
    }

    function drawLineupAttachedCaptain(ctx, name, y, style, size, mark, gap) {
        var width = Math.max(16, size * 1.04);
        var spacing = Number.isFinite(gap) ? gap : Math.max(8, size * 0.28);
        var x = Math.max(0, Math.min(ctx.canvas.width - width, name.x + name.widest + spacing));
        var drawn = drawCaptain(ctx, x, y, style, size, mark);
        return { x: x, y: y, width: drawn.width, height: drawn.height, gap: spacing };
    }

    function drawSponsor(ctx, image, style) {
        if (!image || !image.complete || !image.naturalWidth) {
            return null;
        }
        var width = Number(style.size);
        var height = width * image.naturalHeight / image.naturalWidth;
        var box = { x: Number(style.x), y: Number(style.y), width: width, height: height };
        ctx.drawImage(image, box.x, box.y, width, height);
        return box;
    }

    function loadSponsors(styles, draw) {
        var logos = Object.values(styles || {}).map(function (style) {
            var image = new Image();
            var ready = new Promise(function (resolve) {
                image.onload = function () {
                    resolve();
                    draw();
                };
                image.onerror = resolve;
            });
            image.src = style.url;
            return { image: image, style: style, ready: ready };
        });
        function paint(ctx) {
            logos.forEach(function (logo) {
                drawSponsor(ctx, logo.image, logo.style);
            });
        }
        paint.ready = Promise.all(logos.map(function (logo) { return logo.ready; }));
        return paint;
    }

    function drawLineupInline(ctx, options) {
        var rows = options.rows || [];
        var nameStyle = options.nameStyle || {};
        var numberStyle = options.numberStyle || nameStyle;
        var captainStyle = options.captainStyle || nameStyle;
        var nameSize = Number(options.nameSize) || 48;
        var numberSize = Number(options.numberSize) || nameSize;
        var captainSize = Number(options.captainSize) || nameSize;
        var showNumbers = !!options.showNumbers;
        var withHash = !!options.withHash;
        var mark = options.numberMark || null;
        var captainMark = options.captainMark || null;
        var startX = Number(options.x) || 0;
        var startY = Number(options.y) || 0;
        var maxX = Number(options.maxX) || (startX + 800);
        var rowH = Math.max(nameSize, showNumbers ? numberSize : 0, captainSize);
        var spacing = Number(options.spacing) || 100;
        var gap = lineupRowStep(nameSize, numberSize, captainSize, showNumbers, spacing);
        var comma = ', ';
        var commaWidth = textWidth(ctx, comma, nameStyle, nameSize);
        var space = Math.max(8, nameSize * 0.28) * spacing / 100;
        var captainSpace = Number.isFinite(options.captainGap) ? options.captainGap : space;
        var lines = [{ items: [], width: 0 }];
        var line = lines[0];
        var minX = startX;
        var maxRight = startX;
        var maxBottom = startY + rowH;
        var captainBox = null;
        rows.forEach(function (row, index) {
            var number = String(row.number || '');
            var name = String(row.name || '');
            var numberW = 0;
            if (showNumbers && number !== '') {
                numberW = numberWidth(ctx, number, numberStyle, numberSize, withHash, mark) + space;
            }
            var nameW = textWidth(ctx, name, nameStyle, nameSize);
            var captainW = row.captain ? Math.max(16, captainSize * 1.04) + captainSpace : 0;
            var commaW = index < rows.length - 1 ? commaWidth : 0;
            var itemW = numberW + nameW + captainW + commaW;
            var lineWidth = line.width + (line.items.length ? space : 0) + itemW;
            if (line.items.length && lineWidth > maxX - startX) {
                line = { items: [], width: 0 };
                lines.push(line);
                lineWidth = itemW;
            }
            line.items.push({ row: row, number: number, name: name, nameW: nameW, commaW: commaW });
            line.width = lineWidth;
        });

        var maxY = Number(options.maxY);
        if (maxY && nameSize > 4) {
            var widest = Math.max.apply(null, lines.map(function (entry) { return entry.width; }));
            var availableWidth = Math.max(1, maxX - startX);
            var availableHeight = Math.max(1, maxY - startY);
            var neededHeight = rowH + (lines.length - 1) * gap;
            if (widest > availableWidth || neededHeight > availableHeight) {
                // Rewrap after shrinking rather than dropping names on the last row.
                var scale = Math.max(0.5, Math.min(0.94, availableWidth / widest, availableHeight / neededHeight));
                return drawLineupInline(ctx, Object.assign({}, options, {
                    nameSize: nameSize * scale,
                    numberSize: numberSize * scale,
                    captainSize: captainSize * scale
                }));
            }
        }

        lines.forEach(function (line, index) {
            if (!line.items.length) {
                return;
            }
            var free = Math.max(0, maxX - startX - line.width);
            var alignment = align(nameStyle);
            var cursor = startX + (alignment === 'right' ? free : (alignment === 'center' ? free / 2 : 0));
            var y = startY + index * gap;
            if (index === 0) {
                minX = cursor;
            } else {
                minX = Math.min(minX, cursor);
            }
            var nameY = y + (rowH - nameSize) / 2;
            var numberY = y + (rowH - numberSize) / 2;
            var captainY = y + (rowH - Math.max(16, captainSize * 1.04)) / 2;
            line.items.forEach(function (item) {
                if (showNumbers && item.number !== '') {
                    var drawnNumber = drawNumber(ctx, item.number, cursor, numberY, numberStyle, numberSize, withHash, mark, 0);
                    cursor += drawnNumber.widest + space;
                }
                drawLines(ctx, [item.name], cursor, nameY, nameStyle, nameSize);
                cursor += item.nameW;
                if (item.row.captain) {
                    cursor += captainSpace;
                    var drawnCaptain = drawCaptain(ctx, cursor, captainY, captainStyle, captainSize, captainMark);
                    captainBox = { x: cursor, y: captainY, width: drawnCaptain.width, height: drawnCaptain.height, gap: captainSpace };
                    cursor += Math.max(16, captainSize * 1.04);
                }
                if (item.commaW) {
                    drawLines(ctx, [comma], cursor, nameY, nameStyle, nameSize);
                    cursor += item.commaW;
                }
                maxRight = Math.max(maxRight, cursor);
                cursor += space;
            });
            maxBottom = Math.max(maxBottom, y + rowH);
        });
        return {
            x: minX,
            y: startY,
            width: Math.max(0, maxRight - minX),
            height: Math.max(nameSize, maxBottom - startY),
            captain: captainBox
        };
    }

    window.mcmGraphicText = {
        outlineWidth: outlineWidth,
        family: family,
        font: font,
        align: align,
        color: color,
        size: size,
        load: load,
        drawLines: drawLines,
        drawTitle: drawTitle,
        titleLeftX: titleLeftX,
        drawNumber: drawNumber,
        numberColumnWidth: numberColumnWidth,
        drawCaptain: drawCaptain,
        drawLineupInline: drawLineupInline,
        drawLineupAttachedCaptain: drawLineupAttachedCaptain,
        drawSponsor: drawSponsor,
        loadSponsors: loadSponsors,
        lineupRowStep: lineupRowStep,
        lineupNumberX: lineupNumberX,
        drawLineupName: drawLineupName,
        lineupCaptainGap: lineupCaptainGap,
        textWidth: textWidth,
        maxWidth: maxWidth,
        lineLeft: lineLeft
    };
})();
