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
            ctx.fillText(line, origin, y);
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

    function drawCaptain(ctx, x, y, style, paintSize) {
        var radius = Math.max(10, paintSize * 0.52);
        var cx = x + radius;
        var cy = y + radius;
        ctx.save();
        ctx.strokeStyle = color(style);
        ctx.fillStyle = color(style);
        ctx.lineWidth = Math.max(2, paintSize * 0.08);
        ctx.beginPath();
        ctx.arc(cx, cy, radius, 0, Math.PI * 2);
        ctx.stroke();
        ctx.font = font(style, paintSize * 0.72);
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText('C', cx, cy + paintSize * 0.02);
        ctx.restore();
        return {
            width: radius * 2,
            height: radius * 2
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
        drawCaptain: drawCaptain,
        maxWidth: maxWidth,
        lineLeft: lineLeft
    };
})();
