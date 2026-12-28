(function () {
    var i18n = window.MCM_I18N || {};
    var months = [
        i18n.month_1 || 'Januar', i18n.month_2 || 'Februar', i18n.month_3 || 'März', i18n.month_4 || 'April',
        i18n.month_5 || 'Mai', i18n.month_6 || 'Juni', i18n.month_7 || 'Juli', i18n.month_8 || 'August',
        i18n.month_9 || 'September', i18n.month_10 || 'Oktober', i18n.month_11 || 'November', i18n.month_12 || 'Dezember'
    ];
    var weekdays = [i18n.wd_mo || 'Mo', i18n.wd_tu || 'Di', i18n.wd_we || 'Mi', i18n.wd_th || 'Do', i18n.wd_fr || 'Fr', i18n.wd_sa || 'Sa', i18n.wd_su || 'So'];
    var dateNames = [i18n.day_su || 'Sonntag', i18n.day_mo || 'Montag', i18n.day_tu || 'Dienstag', i18n.day_we || 'Mittwoch', i18n.day_th || 'Donnerstag', i18n.day_fr || 'Freitag', i18n.day_sa || 'Samstag'];
    var pickers = [];

    function pad(value) {
        return String(value).padStart(2, '0');
    }

    function parseDate(value) {
        var match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
        if (!match) {
            return null;
        }
        var date = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
        if (date.getFullYear() !== Number(match[1]) || date.getMonth() !== Number(match[2]) - 1 || date.getDate() !== Number(match[3])) {
            return null;
        }
        return date;
    }

    function formatDateValue(date) {
        return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
    }

    function formatDateLabel(value) {
        var date = parseDate(value);
        if (!date) {
            return i18n.choose_date || 'Datum wählen';
        }
        return dateNames[date.getDay()] + ', ' + date.getDate() + '. ' + months[date.getMonth()] + ' ' + date.getFullYear();
    }

    function parseTime(value) {
        var match = /^(\d{2}):(\d{2})$/.exec(value || '');
        if (!match) {
            return null;
        }
        var hour = Number(match[1]);
        var minute = Number(match[2]);
        if (hour > 23 || minute > 59) {
            return null;
        }
        return { hour: hour, minute: minute };
    }

    function todayValue() {
        return formatDateValue(new Date());
    }

    var timePicker = null;

    function closeOthers(except) {
        pickers.forEach(function (picker) {
            if (picker !== except) {
                picker.close();
            }
        });
        if (timePicker && timePicker !== except) {
            timePicker.close();
        }
        document.querySelectorAll('[data-picker].is-open').forEach(function (club) {
            if (typeof club.closePicker === 'function') {
                club.closePicker();
            }
        });
    }

    var timeHour = document.getElementById('time-hour');
    var timeMinute = document.getElementById('time-minute');
    var timeField = document.getElementById('time');
    var timeInput = document.getElementById('time-input');
    var timeRoot = document.querySelector('.when-time');
    var timeTrigger = document.getElementById('time-trigger');
    var timeToggle = document.getElementById('time-toggle');
    var timePanel = document.getElementById('time-panel');
    var hourWheel = null;
    var minuteWheel = null;
    var timeOpen = false;
    var ITEM_H = 36;
    var LOOPS = 9;
    var desktopTimeQuery = window.matchMedia('(min-width: 1101px)');

    function desktopTimeInput() {
        return desktopTimeQuery.matches;
    }

    function parseTypedTime(value) {
        var raw = String(value || '').trim().replace(/[.\s]/g, ':');
        var match = /^(\d{1,2}):(\d{2})$/.exec(raw);
        if (!match && /^\d{3,4}$/.test(raw)) {
            match = raw.length === 3 ? /^(\d)(\d{2})$/.exec(raw) : /^(\d{2})(\d{2})$/.exec(raw);
        }
        if (!match) {
            return null;
        }
        var hour = Number(match[1]);
        var minute = Number(match[2]);
        if (hour > 23 || minute > 59) {
            return null;
        }
        return { hour: hour, minute: minute };
    }

    function paintTimeInput() {
        if (!timeInput || !timeField) {
            return;
        }
        var time = parseTime(timeField.value);
        timeInput.value = time ? pad(time.hour) + ':' + pad(time.minute) : '';
        timeInput.placeholder = i18n.choose_time || 'Uhrzeit wählen';
    }

    function syncTimeInputMode() {
        if (!timeInput) {
            return;
        }
        var desktop = desktopTimeInput();
        timeInput.readOnly = !desktop;
        timeInput.tabIndex = desktop ? 0 : -1;
    }

    function writeTime() {
        if (!timeField || !hourWheel || !minuteWheel) {
            return;
        }
        timeField.value = pad(hourWheel.value) + ':' + pad(minuteWheel.value);
        paintTimeInput();
    }

    function readTime() {
        if (!timeField || !hourWheel || !minuteWheel) {
            return;
        }
        var time = parseTime(timeField.value) || { hour: 15, minute: 0 };
        hourWheel.setValue(time.hour, false);
        minuteWheel.setValue(time.minute, false);
        writeTime();
    }

    function applyTypedTime(commit) {
        if (!timeInput || !timeField) {
            return false;
        }
        var typed = parseTypedTime(timeInput.value);
        if (!typed) {
            if (commit) {
                paintTimeInput();
            }
            return false;
        }
        timeField.value = pad(typed.hour) + ':' + pad(typed.minute);
        if (hourWheel && minuteWheel) {
            hourWheel.setValue(typed.hour, false);
            minuteWheel.setValue(typed.minute, false);
        }
        if (commit) {
            paintTimeInput();
        }
        return true;
    }

    function setPanelOpen(panel, open) {
        if (!panel) {
            return;
        }
        panel.hidden = false;
        panel.setAttribute('aria-hidden', open ? 'false' : 'true');
        if ('inert' in panel) {
            panel.inert = !open;
        }
    }

    function setTimeOpen(open) {
        if (!timeRoot || !timePanel || !timeToggle) {
            return;
        }
        if (open === timeOpen) {
            return;
        }
        timeOpen = open;
        timeRoot.classList.toggle('is-open', open);
        timeToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        setPanelOpen(timePanel, open);
        if (open) {
            closeOthers(timePicker);
            window.requestAnimationFrame(function () {
                readTime();
                timePanel.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            });
        }
    }

    function TimeWheel(root, max) {
        this.root = root;
        this.max = max;
        this.count = max + 1;
        this.value = 0;
        this.syncing = false;
        this.snapTimer = 0;
        this.build();
        this.bind();
    }

    TimeWheel.prototype.build = function () {
        var html = '<div class="when-wheel-pad"></div>';
        var loop;
        var value;
        for (loop = 0; loop < LOOPS; loop += 1) {
            for (value = 0; value < this.count; value += 1) {
                html += '<div class="when-wheel-item" role="option" data-value="' + value + '">' + pad(value) + '</div>';
            }
        }
        html += '<div class="when-wheel-pad"></div>';
        this.root.innerHTML = html;
        this.items = this.root.querySelectorAll('.when-wheel-item');
        this.layout();
    };

    TimeWheel.prototype.layout = function () {
        var pad = Math.max(0, (this.root.clientHeight - ITEM_H) / 2);
        this.root.querySelectorAll('.when-wheel-pad').forEach(function (el) {
            el.style.height = pad + 'px';
        });
    };

    TimeWheel.prototype.bind = function () {
        var self = this;
        this.root.addEventListener('scroll', function () {
            self.onScroll();
        }, { passive: true });
        this.root.addEventListener('click', function (event) {
            var item = event.target.closest('.when-wheel-item');
            if (!item || !self.root.contains(item)) {
                return;
            }
            self.scrollToIndex(Array.prototype.indexOf.call(self.items, item), true);
        });
        this.root.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
                event.preventDefault();
                var next = self.value + (event.key === 'ArrowDown' ? 1 : -1);
                if (next < 0) {
                    next = self.max;
                }
                if (next > self.max) {
                    next = 0;
                }
                self.setValue(next, true);
                writeTime();
            }
        });
        this.root.addEventListener('wheel', function (event) {
            event.stopPropagation();
        }, { passive: true });
        this.root.addEventListener('touchmove', function (event) {
            event.stopPropagation();
        }, { passive: true });
    };

    TimeWheel.prototype.indexFromScroll = function () {
        return Math.round(this.root.scrollTop / ITEM_H);
    };

    TimeWheel.prototype.valueFromIndex = function (index) {
        return ((index % this.count) + this.count) % this.count;
    };

    TimeWheel.prototype.paint = function () {
        var center = this.root.scrollTop + this.root.clientHeight / 2;
        var i;
        for (i = 0; i < this.items.length; i += 1) {
            var item = this.items[i];
            var itemCenter = item.offsetTop + ITEM_H / 2;
            var dist = (itemCenter - center) / ITEM_H;
            var abs = Math.abs(dist);
            item.style.opacity = String(Math.max(0.16, 1 - abs * 0.28));
            item.style.transform = 'rotateX(' + (dist * -16) + 'deg) scale(' + Math.max(0.78, 1 - abs * 0.07) + ')';
            item.setAttribute('aria-selected', abs < 0.5 ? 'true' : 'false');
        }
    };

    TimeWheel.prototype.onScroll = function () {
        var self = this;
        this.paint();
        if (this.syncing) {
            return;
        }
        this.value = this.valueFromIndex(this.indexFromScroll());
        writeTime();
        window.clearTimeout(this.snapTimer);
        this.snapTimer = window.setTimeout(function () {
            self.settle();
        }, 80);
    };

    TimeWheel.prototype.scrollToIndex = function (index, smooth) {
        var top = index * ITEM_H;
        this.syncing = true;
        if (smooth && this.root.scrollTo) {
            this.root.scrollTo({ top: top, behavior: 'smooth' });
        } else {
            this.root.scrollTop = top;
        }
        this.value = this.valueFromIndex(index);
        this.paint();
        writeTime();
        var self = this;
        window.setTimeout(function () {
            self.syncing = false;
            self.paint();
            writeTime();
        }, smooth ? 280 : 0);
    };

    TimeWheel.prototype.setValue = function (value, smooth) {
        if (this.root.clientHeight === 0) {
            this.value = value;
            return;
        }
        this.layout();
        var middle = Math.floor(LOOPS / 2) * this.count;
        this.scrollToIndex(middle + value, !!smooth);
    };

    TimeWheel.prototype.settle = function () {
        var index = this.indexFromScroll();
        var value = this.valueFromIndex(index);
        var middle = Math.floor(LOOPS / 2) * this.count;
        this.value = value;
        writeTime();
        if (index < this.count || index >= this.count * (LOOPS - 1)) {
            this.scrollToIndex(middle + value, false);
            return;
        }
        if (Math.abs(this.root.scrollTop - index * ITEM_H) > 0.5) {
            this.scrollToIndex(index, true);
            return;
        }
        this.paint();
    };

    function bindTimeFields() {
        if (!timeField || !timeHour || !timeMinute) {
            return;
        }
        hourWheel = new TimeWheel(timeHour, 23);
        minuteWheel = new TimeWheel(timeMinute, 59);
        setPanelOpen(timePanel, false);
        syncTimeInputMode();
        paintTimeInput();
        timePicker = {
            close: function () {
                setTimeOpen(false);
            }
        };
        if (timeTrigger) {
            timeTrigger.addEventListener('click', function (event) {
                if (desktopTimeInput() && event.target === timeInput) {
                    return;
                }
                setTimeOpen(!timeOpen);
            });
        }
        if (timeToggle) {
            timeToggle.addEventListener('click', function (event) {
                event.stopPropagation();
                setTimeOpen(!timeOpen);
            });
        }
        if (timeInput) {
            timeInput.addEventListener('focus', function () {
                if (!desktopTimeInput()) {
                    timeInput.blur();
                    setTimeOpen(true);
                }
            });
            timeInput.addEventListener('input', function () {
                applyTypedTime(false);
            });
            timeInput.addEventListener('blur', function () {
                applyTypedTime(true);
            });
            timeInput.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    applyTypedTime(true);
                    timeInput.blur();
                }
            });
        }
        if (desktopTimeQuery.addEventListener) {
            desktopTimeQuery.addEventListener('change', syncTimeInputMode);
        }
    }

    function WhenPicker(root) {
        this.root = root;
        this.kind = root.getAttribute('data-when');
        this.field = root.querySelector('input[type="hidden"]');
        this.trigger = root.querySelector('.when-trigger');
        this.valueEl = root.querySelector('.when-value');
        this.panel = root.querySelector('.when-panel');
        this.open = false;
        this.view = parseDate(this.field.value) || new Date();
        setPanelOpen(this.panel, false);
        this.bind();
        this.sync();
    }

    WhenPicker.prototype.bind = function () {
        var self = this;
        this.trigger.addEventListener('click', function () {
            self.setOpen(!self.open);
        });
        this.panel.addEventListener('click', function (event) {
            var button = event.target.closest('button');
            if (!button || !self.panel.contains(button)) {
                return;
            }
            event.stopPropagation();
            self.onPanelClick(button);
        });
    };

    WhenPicker.prototype.sync = function () {
        if (this.kind === 'date') {
            this.valueEl.textContent = formatDateLabel(this.field.value);
            var selected = parseDate(this.field.value);
            if (selected) {
                this.view = selected;
            }
        } else {
            var time = parseTime(this.field.value);
            this.valueEl.textContent = time ? pad(time.hour) + ':' + pad(time.minute) : (i18n.choose_time || 'Uhrzeit wählen');
        }
        this.valueEl.classList.toggle('is-placeholder', this.kind === 'date' ? !parseDate(this.field.value) : !parseTime(this.field.value));
        if (this.open) {
            this.render();
        }
    };

    WhenPicker.prototype.setOpen = function (open) {
        var self = this;
        if (open === this.open) {
            return;
        }
        this.open = open;
        this.root.classList.toggle('is-open', open);
        this.trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        setPanelOpen(this.panel, open);
        if (open) {
            closeOthers(this);
            this.sync();
            this.render();
            window.requestAnimationFrame(function () {
                self.panel.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            });
        }
    };

    WhenPicker.prototype.close = function () {
        this.setOpen(false);
    };

    WhenPicker.prototype.onPanelClick = function (button) {
        if (button.hasAttribute('data-month')) {
            var next = new Date(this.view.getFullYear(), this.view.getMonth() + Number(button.getAttribute('data-month')), 1);
            this.view = next;
            this.render();
            return;
        }
        if (button.hasAttribute('data-date')) {
            this.field.value = button.getAttribute('data-date');
            this.sync();
            this.close();
            this.trigger.focus();
            return;
        }
    };

    WhenPicker.prototype.render = function () {
        if (this.kind === 'date') {
            this.panel.innerHTML = this.dateHtml();
        }
    };

    WhenPicker.prototype.dateHtml = function () {
        var year = this.view.getFullYear();
        var month = this.view.getMonth();
        var first = new Date(year, month, 1);
        var startOffset = (first.getDay() + 6) % 7;
        var daysInMonth = new Date(year, month + 1, 0).getDate();
        var selected = this.field.value;
        var today = todayValue();
        var html = '<div class="when-cal-head">';
        html += '<button type="button" class="when-nav when-nav-prev" data-month="-1" aria-label="' + (i18n.prev_month || 'Vorheriger Monat') + '"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M14.5 6L8.5 12l6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg></button>';
        html += '<strong>' + months[month] + ' ' + year + '</strong>';
        html += '<button type="button" class="when-nav when-nav-next" data-month="1" aria-label="' + (i18n.next_month || 'Nächster Monat') + '"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M9.5 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg></button>';
        html += '</div><div class="when-week">';
        weekdays.forEach(function (day) {
            html += '<span>' + day + '</span>';
        });
        html += '</div><div class="when-days">';
        var cell = 0;
        var day;
        for (cell = 0; cell < startOffset; cell += 1) {
            html += '<span></span>';
        }
        for (day = 1; day <= daysInMonth; day += 1) {
            var value = year + '-' + pad(month + 1) + '-' + pad(day);
            var classes = 'when-day';
            if (value === selected) {
                classes += ' is-selected';
            }
            if (value === today) {
                classes += ' is-today';
            }
            html += '<button type="button" class="' + classes + '" data-date="' + value + '">' + day + '</button>';
        }
        html += '</div><div class="when-shortcuts">';
        html += '<button type="button" data-date="' + today + '">' + (i18n.today || 'Heute') + '</button>';
        var tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        html += '<button type="button" data-date="' + formatDateValue(tomorrow) + '">' + (i18n.tomorrow || 'Morgen') + '</button>';
        html += '</div>';
        return html;
    };

    function syncAll() {
        pickers.forEach(function (picker) {
            picker.sync();
        });
        if (timeOpen) {
            readTime();
        } else {
            paintTimeInput();
        }
    }

    function closeAll() {
        pickers.forEach(function (picker) {
            picker.close();
        });
        setTimeOpen(false);
    }

    bindTimeFields();

    document.querySelectorAll('[data-when="date"]').forEach(function (root) {
        pickers.push(new WhenPicker(root));
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('[data-when]')) {
            closeAll();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeAll();
        }
    });

    window.MCMWhen = {
        sync: syncAll,
        close: closeAll
    };
})();
