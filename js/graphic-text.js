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

    function size(style, fallback) {
        var value = Number(style && style.size);
        return value >= 16 && value <= 200 ? value : fallback;
    }

    function load(style) {
        if (!style || !style.fontUrl || !style.font || typeof FontFace === 'undefined') {
            return document.fonts.ready;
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

    function paintGlyph(ctx, text, x, y, style, paintSize) {
        ctx.save();
        if (style && style.italic) {
            ctx.translate(x, y);
            ctx.transform(1, 0, -0.22, 1, 0, 0);
            x = 0;
            y = 0;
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
        ctx.textBaseline = 'top';
        ctx.fillStyle = color(style);
        ctx.font = font(style, paintSize);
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
            paintGlyph(ctx, line, origin, y, style, paintSize);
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
        var width = textWidth(ctx, text, style, paintSize);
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
        var left = titleLeftX(ctx, text, style, paintSize, style && style.x);
        var drawStyle = {};
        Object.keys(style || {}).forEach(function (key) {
            drawStyle[key] = style[key];
        });
        drawStyle.align = 'left';
        return drawLines(ctx, [text], left, Number(style && style.y) || 0, drawStyle, paintSize);
    }

    function textWidth(ctx, text, style, paintSize) {
        var line = style && style.uppercase ? String(text || '').toUpperCase() : String(text || '');
        ctx.font = font(style, paintSize);
        return ctx.measureText(line).width;
    }

    function captainXAfterName(ctx, name, nameStyle, nameSize, nameX, captainX, sampleName) {
        var sampleWidth = textWidth(ctx, sampleName, nameStyle, nameSize);
        var nameWidth = textWidth(ctx, name, nameStyle, nameSize);
        var gap = Number(captainX) - (Number(nameX) + sampleWidth);
        return Number(nameX) + nameWidth + gap;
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

    function numberEndX(ctx, number, x, style, paintSize, withHash, mark, columnWidth) {
        var width = numberWidth(ctx, number, style, paintSize, withHash, mark);
        return alignedNumberX(x, width, columnWidth, style) + width;
    }

    function captainDrawX(ctx, options) {
        var captainX = Number(options.captainX);
        var nameX = Number(options.nameX);
        var nameStyle = options.nameStyle;
        var nameSize = options.nameSize;
        if (options.showNumbers && captainX < nameX) {
            var numberX = Number(options.numberX);
            var sampleNumberEnd = numberEndX(
                ctx,
                options.sampleNumber || '',
                numberX,
                options.numberStyle,
                options.numberSize,
                options.withHash,
                options.numberMark,
                options.numberColumnWidth
            );
            var actualNumberEnd = numberEndX(
                ctx,
                options.number || '',
                numberX,
                options.numberStyle,
                options.numberSize,
                options.withHash,
                options.numberMark,
                options.numberColumnWidth
            );
            return actualNumberEnd + (captainX - sampleNumberEnd);
        }
        return captainXAfterName(
            ctx,
            options.name,
            nameStyle,
            nameSize,
            nameX,
            captainX,
            options.sampleName
        );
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
        var radius = Math.max(10, paintSize * 0.52);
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
        var gap = rowH * 1.15;
        var comma = ', ';
        var commaWidth = textWidth(ctx, comma, nameStyle, nameSize);
        var space = Math.max(8, nameSize * 0.28);
        var x = startX;
        var y = startY;
        var minX = startX;
        var maxRight = startX;
        var maxBottom = startY + rowH;
        rows.forEach(function (row, index) {
            var number = String(row.number || '');
            var name = String(row.name || '');
            var numberW = 0;
            if (showNumbers && number !== '') {
                numberW = numberWidth(ctx, number, numberStyle, numberSize, withHash, mark) + space;
            }
            var nameW = textWidth(ctx, name, nameStyle, nameSize);
            var captainW = row.captain ? Math.max(20, captainSize * 1.04) + space : 0;
            var commaW = index < rows.length - 1 ? commaWidth : 0;
            var itemW = numberW + nameW + captainW + commaW;
            if (x > startX && x + itemW > maxX) {
                x = startX;
                y += gap;
            }
            var cursor = x;
            var nameY = y + (rowH - nameSize) / 2;
            var numberY = y + (rowH - numberSize) / 2;
            var captainY = y + (rowH - Math.max(20, captainSize * 1.04)) / 2;
            if (showNumbers && number !== '') {
                var drawnNumber = drawNumber(ctx, number, cursor, numberY, numberStyle, numberSize, withHash, mark, 0);
                cursor += drawnNumber.widest + space;
            }
            drawLines(ctx, [name], cursor, nameY, nameStyle, nameSize);
            cursor += nameW;
            if (row.captain) {
                cursor += space;
                drawCaptain(ctx, cursor, captainY, captainStyle, captainSize, captainMark);
                cursor += Math.max(20, captainSize * 1.04);
            }
            if (index < rows.length - 1) {
                drawLines(ctx, [comma], cursor, nameY, nameStyle, nameSize);
                cursor += commaWidth;
            }
            maxRight = Math.max(maxRight, cursor);
            maxBottom = Math.max(maxBottom, y + rowH);
            x = cursor + space;
        });
        return {
            x: minX,
            y: startY,
            width: Math.max(0, maxRight - minX),
            height: Math.max(nameSize, maxBottom - startY)
        };
    }

    window.mcmGraphicText = {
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
        captainXAfterName: captainXAfterName,
        captainDrawX: captainDrawX,
        textWidth: textWidth,
        maxWidth: maxWidth,
        lineLeft: lineLeft
    };
})();
