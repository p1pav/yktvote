document.addEventListener('DOMContentLoaded', () => {

    // Интерактивная карусель «Активное голосование» на главной (колёсико мыши, стрелки, точки)
    const homeCarousel = document.getElementById('homeVoteCarousel');
    if (homeCarousel) {
        let slides = [];
        try {
            slides = JSON.parse(homeCarousel.dataset.slides || '[]');
        } catch (e) {
            slides = [];
        }

        if (slides.length > 1) {
            const activeDot = homeCarousel.querySelector('.carousel-dot.is-active');
            let curIdx = activeDot ? Number(activeDot.dataset.slideIdx || 0) : 0;

            const photoEl = document.getElementById('homeVotePhoto');
            const photoLinkEl = document.getElementById('homeVotePhotoLink');
            const titleLinkEl = document.getElementById('homeVoteTitleLink');
            const descEl = document.getElementById('homeVoteDesc');
            const distEl = document.getElementById('homeVoteDist');
            const catEl = document.getElementById('homeVoteCat');
            const countEl = document.getElementById('homeVoteCount');
            const pctEl = document.getElementById('homeVotePct');
            const barEl = document.getElementById('homeVoteBar');
            const btnEl = document.getElementById('homeVoteBtn');
            const posterBtnEl = document.getElementById('homePosterBtn');
            const dateEl = document.getElementById('homeVoteDate');
            const dots = homeCarousel.querySelectorAll('.carousel-dot[data-slide-idx]');
            const prevBtn = document.getElementById('homeVotePrev');
            const nextBtn = document.getElementById('homeVoteNext');

            const showSlide = (nextIdx) => {
                curIdx = (nextIdx + slides.length) % slides.length;
                const s = slides[curIdx];
                if (!s) return;
                if (photoEl) { photoEl.src = s.photo; photoEl.alt = s.title; }
                if (photoLinkEl) photoLinkEl.href = s.url;
                if (titleLinkEl) { titleLinkEl.textContent = s.title; titleLinkEl.href = s.url; }
                if (descEl) descEl.textContent = s.description;
                if (distEl) distEl.textContent = s.district;
                if (catEl) {
                    catEl.textContent = s.category;
                    catEl.style.display = s.category ? '' : 'none';
                }
                if (countEl) countEl.textContent = String(s.votes).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
                if (pctEl) pctEl.textContent = `${s.pct}%`;
                if (barEl) barEl.style.width = `${s.pct}%`;
                if (btnEl) btnEl.href = s.url;
                if (posterBtnEl) posterBtnEl.href = 'poster.php?survey=' + encodeURIComponent(s.id);
                if (dateEl) dateEl.textContent = `Срок: до ${s.ends_at}`;
                dots.forEach((d, idx) => d.classList.toggle('is-active', idx === curIdx));
            };

            dots.forEach(dot => {
                dot.addEventListener('click', () => {
                    const idx = Number(dot.dataset.slideIdx || 0);
                    showSlide(idx);
                });
            });

            if (prevBtn) prevBtn.addEventListener('click', () => showSlide(curIdx - 1));
            if (nextBtn) nextBtn.addEventListener('click', () => showSlide(curIdx + 1));

            let lastWheelAt = 0;
            homeCarousel.addEventListener('wheel', (e) => {
                const delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY;
                if (Math.abs(delta) < 6) return;
                e.preventDefault();
                const now = Date.now();
                if (now - lastWheelAt < 250) return;
                lastWheelAt = now;
                showSlide(delta > 0 ? curIdx + 1 : curIdx - 1);
            }, { passive: false });
        }
    }


    // Живая погода в Якутске (Open-Meteo, координаты 62.0355, 129.6755)
    const weatherTempEl = document.getElementById('yktWeatherTemp');
    const weatherDescEl = document.getElementById('yktWeatherDesc');
    const weatherIconEl = document.getElementById('yktWeatherIcon');

    const weatherSvgs = {
        snow: '<svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M2 12h20"/><path d="m4.9 4.9 14.2 14.2"/><path d="m19.1 4.9-14.2 14.2"/></svg>',
        sun: '<svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>',
        cloud: '<svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z"/></svg>'
    };

    const mapWmoWeather = (code, temp) => {
        if (code === 0) return { icon: temp <= -20 ? weatherSvgs.snow : weatherSvgs.sun, text: 'Ясно' };
        if (code >= 1 && code <= 3) return { icon: weatherSvgs.cloud, text: 'Облачно' };
        if (code === 45 || code === 48) return { icon: weatherSvgs.cloud, text: 'Туман' };
        if ((code >= 51 && code <= 86) || (code >= 95)) return { icon: weatherSvgs.snow, text: 'Снег' };
        return { icon: temp <= -15 ? weatherSvgs.snow : weatherSvgs.cloud, text: 'Якутск' };
    };

    const renderYakutskWeather = (temp, code) => {
        if (!weatherTempEl || typeof temp !== 'number' || Number.isNaN(temp)) return;
        const rounded = Math.round(temp);
        const sign = rounded > 0 ? '+' : '';
        const info = mapWmoWeather(Number(code), rounded);
        weatherTempEl.textContent = `${sign}${rounded}°C`;
        if (weatherIconEl) weatherIconEl.innerHTML = info.icon;
        if (weatherDescEl) weatherDescEl.textContent = `Якутск • ${info.text}`;
    };

    if (weatherTempEl) {
        const cacheKey = 'ykt_weather_cache_v1';
        let usedFreshCache = false;
        try {
            const raw = localStorage.getItem(cacheKey);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (parsed && typeof parsed.temp === 'number') {
                    renderYakutskWeather(parsed.temp, parsed.code);
                    if (Date.now() - (parsed.ts || 0) < 15 * 60 * 1000) {
                        usedFreshCache = true;
                    }
                }
            }
        } catch (e) {}

        if (!usedFreshCache) {
            fetch('https://api.open-meteo.com/v1/forecast?latitude=62.0355&longitude=129.6755&current=temperature_2m,weather_code&timezone=Asia%2FYakutsk')
                .then(r => r.ok ? r.json() : Promise.reject(new Error('Weather HTTP error')))
                .then(data => {
                    const cur = data && data.current;
                    if (cur && typeof cur.temperature_2m === 'number') {
                        renderYakutskWeather(cur.temperature_2m, cur.weather_code);
                        try {
                            localStorage.setItem(cacheKey, JSON.stringify({
                                temp: cur.temperature_2m,
                                code: cur.weather_code,
                                ts: Date.now()
                            }));
                        } catch (e) {}
                    }
                })
                .catch(() => {
                    if (weatherTempEl.textContent === '...°C') {
                        weatherTempEl.textContent = '— °C';
                        if (weatherDescEl) weatherDescEl.textContent = 'Якутск';
                    }
                });
        }
    }

    const fsButtons = document.querySelectorAll('.fs-btn');
    const fsLabels = { '1': 'А', '2': 'А+', '3': 'А++' };

    const applyFontLevel = (level) => {
        const validLevel = ['1', '2', '3'].includes(String(level)) ? String(level) : '1';
        document.body.classList.remove('fs-2', 'fs-3');
        if (validLevel === '2') document.body.classList.add('fs-2');
        if (validLevel === '3') document.body.classList.add('fs-3');
        fsButtons.forEach(btn => btn.classList.toggle('active', btn.dataset.fs === validLevel));
        const badge = document.getElementById('headerViewBadge');
        if (badge && badge.dataset.lang) {
            badge.title = `Настройки вида (${badge.dataset.lang}, шрифт ${fsLabels[validLevel]})`;
        }
    };

    const savedFs = localStorage.getItem('yakutsk_fs_level') || '1';
    applyFontLevel(savedFs);

    fsButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const level = btn.dataset.fs || '1';
            localStorage.setItem('yakutsk_fs_level', level);
            applyFontLevel(level);
        });
    });

    const btnTheme = document.getElementById('btnTheme');
    const btnThemeQuick = document.getElementById('btnThemeQuick');

    const applyTheme = (isLight) => {
        document.body.classList.toggle('light-theme', Boolean(isLight));
        document.body.classList.toggle('dark-theme', !isLight);
        if (btnTheme) {
            btnTheme.classList.toggle('active', !isLight);
            btnTheme.textContent = isLight ? 'Светлая тема' : 'Тёмная тема';
        }
        if (btnThemeQuick) {
            btnThemeQuick.textContent = isLight ? '☀️ Светлая' : '🌙 Тёмная';
        }
    };

    const savedLight = localStorage.getItem('yakutsk_light_theme') === '1';
    applyTheme(savedLight);

    const isLightMode = () => document.body.classList.contains('light-theme');

    const toggleTheme = () => {
        const nextLight = !isLightMode();
        localStorage.setItem('yakutsk_light_theme', nextLight ? '1' : '0');
        applyTheme(nextLight);
    };

    if (btnTheme) btnTheme.addEventListener('click', toggleTheme);
    if (btnThemeQuick) btnThemeQuick.addEventListener('click', toggleTheme);

    window.addEventListener('storage', (e) => {
        if (e.key === 'yakutsk_light_theme') {
            applyTheme(e.newValue === '1');
        }
        if (e.key === 'yakutsk_fs_level' && e.newValue) {
            applyFontLevel(e.newValue);
        }
    });

    const fillModPresetBtn = document.getElementById('fillModPresetBtn');
    if (fillModPresetBtn) {
        fillModPresetBtn.addEventListener('click', () => {
            const loginInp = document.getElementById('modLogin');
            const passInp = document.getElementById('modPass');
            if (loginInp) loginInp.value = 'testuser1';
            if (passInp) passInp.value = 'testuser11';
        });
    }

    const formatRuPhone = (raw) => {
        let digits = String(raw || '').replace(/\D+/g, '');
        if (!digits) return '';
        if (digits[0] === '8') digits = '7' + digits.slice(1);
        if (digits[0] !== '7') digits = '7' + digits;
        digits = digits.slice(0, 11);
        let res = '+7';
        if (digits.length > 1) res += ' (' + digits.slice(1, 4);
        if (digits.length >= 4) res += ') ' + digits.slice(4, 7);
        if (digits.length >= 7) res += '-' + digits.slice(7, 9);
        if (digits.length >= 9) res += '-' + digits.slice(9, 11);
        return res;
    };

    document.querySelectorAll('.js-phone-mask').forEach(inp => {
        inp.addEventListener('input', () => {
            inp.value = formatRuPhone(inp.value);
        });
    });

    const dropdowns = document.querySelectorAll('[data-dropdown]');
    const closeAllDropdowns = (except = null) => {
        dropdowns.forEach(dd => {
            if (dd !== except) {
                dd.classList.remove('is-open');
                const btn = dd.querySelector('button[aria-expanded]');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            }
        });
    };

    dropdowns.forEach(dd => {
        const trigger = dd.querySelector('button[aria-expanded]');
        if (!trigger) return;
        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const willOpen = !dd.classList.contains('is-open');
            closeAllDropdowns(dd);
            const mobDr = document.getElementById('mobileDrawer');
            const mobTg = document.getElementById('mobileNavToggle');
            if (willOpen && mobDr && mobDr.classList.contains('is-open')) {
                mobDr.classList.remove('is-open');
                if (mobTg) {
                    mobTg.classList.remove('is-open');
                    mobTg.setAttribute('aria-expanded', 'false');
                }
            }
            dd.classList.toggle('is-open', willOpen);
            trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('[data-dropdown]')) {
            closeAllDropdowns();
        }
    });

    const mobileToggle = document.getElementById('mobileNavToggle');
    const mobileDrawer = document.getElementById('mobileDrawer');
    if (mobileToggle && mobileDrawer) {
        mobileToggle.addEventListener('click', () => {
            closeAllDropdowns();
            const opened = mobileDrawer.classList.toggle('is-open');
            mobileToggle.classList.toggle('is-open', opened);
            mobileToggle.setAttribute('aria-expanded', opened ? 'true' : 'false');
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAllDropdowns();
            if (mobileDrawer && mobileDrawer.classList.contains('is-open')) {
                mobileDrawer.classList.remove('is-open');
                if (mobileToggle) {
                    mobileToggle.classList.remove('is-open');
                    mobileToggle.setAttribute('aria-expanded', 'false');
                }
            }
        }
    });

    // Подвкладки личного кабинета
    const cabTabs = document.querySelectorAll('.cab-subtab[data-cab-section]');
    if (cabTabs.length > 0) {
        const panes = document.querySelectorAll('[data-cab-pane]');
        cabTabs.forEach(tabBtn => {
            tabBtn.addEventListener('click', () => {
                const sec = tabBtn.getAttribute('data-cab-section') || 'all';
                cabTabs.forEach(b => b.classList.toggle('active', b === tabBtn));
                panes.forEach(p => {
                    const pName = p.getAttribute('data-cab-pane');
                    if (sec === 'all') {
                        p.style.display = '';
                    } else if (sec === 'ideas') {
                        p.style.display = pName === 'ideas' ? '' : 'none';
                    } else if (sec === 'votes') {
                        p.style.display = pName === 'votes' ? '' : 'none';
                    }
                });
            });
        });
    }

    const surveySelect = document.getElementById('surveySelect');
    if (surveySelect && surveySelect.form) {
        surveySelect.addEventListener('change', () => surveySelect.form.submit());
    }

    const districtFilter = document.getElementById('districtFilter');
    if (districtFilter && districtFilter.form) {
        districtFilter.addEventListener('change', () => districtFilter.form.submit());
    }

    const addrInput = document.getElementById('addressInput');
    document.querySelectorAll('.chip-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            if (addrInput) {
                addrInput.value = btn.dataset.addr || '';
                addrInput.focus();
            }
        });
    });

    const photoInput = document.getElementById('photoInput');
    const previewWrap = document.getElementById('photoPreviewWrap');
    const previewImg = document.getElementById('photoPreviewImg');
    const previewMeta = document.getElementById('photoPreviewMeta');
    let lastPreviewUrl = null;
    if (photoInput && previewWrap && previewImg) {
        photoInput.addEventListener('change', () => {
            if (lastPreviewUrl) {
                URL.revokeObjectURL(lastPreviewUrl);
                lastPreviewUrl = null;
            }
            const file = photoInput.files && photoInput.files[0];
            if (!file) {
                previewWrap.style.display = 'none';
                return;
            }
            const sizeKb = Math.round(file.size / 1024);
            if (previewMeta) {
                previewMeta.textContent = `${file.name} (${sizeKb} КБ)`;
            }
            lastPreviewUrl = URL.createObjectURL(file);
            previewImg.src = lastPreviewUrl;
            previewWrap.style.display = 'flex';
        });
    }

    const ideaTitleInput = document.getElementById('ideaTitle');
    const similarBox = document.getElementById('similarIdeasBox');
    const similarList = document.getElementById('similarIdeasList');
    if (ideaTitleInput && similarBox && similarList) {
        let existingIdeas = [];
        try {
            existingIdeas = JSON.parse(similarBox.dataset.existing || '[]');
        } catch (e) {
            existingIdeas = [];
        }

        const escapeHtml = (s) => String(s || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');

        ideaTitleInput.addEventListener('input', () => {
            const raw = ideaTitleInput.value.trim().toLowerCase();
            if (raw.length < 4) {
                similarBox.style.display = 'none';
                return;
            }
            const tokens = raw.split(/\s+/).filter(w => w.length >= 4);
            if (tokens.length === 0) {
                similarBox.style.display = 'none';
                return;
            }
            const matches = existingIdeas.filter(it => {
                const hay = (it.title + ' ' + it.address).toLowerCase();
                return tokens.some(t => hay.includes(t));
            }).slice(0, 3);

            if (matches.length === 0) {
                similarBox.style.display = 'none';
                return;
            }
            similarList.innerHTML = matches.map(m => `
                <div class="similar-item">
                    <span><strong>${escapeHtml(m.title)}</strong> (${escapeHtml(m.district)})</span>
                    <a href="index.php?tab=voting&survey=${Number(m.survey_id) || 0}" class="inline-link">Поддержать голосом →</a>
                </div>
            `).join('');
            similarBox.style.display = 'block';
        });
    }

    const copyBtn = document.getElementById('copyReceiptBtn');
    const codeEl = document.getElementById('receiptCodeVal');
    if (copyBtn && codeEl && navigator.clipboard) {
        copyBtn.addEventListener('click', () => {
            navigator.clipboard.writeText(codeEl.textContent.trim()).then(() => {
                copyBtn.textContent = 'Скопировано ✓';
            }).catch(() => {});
        });
    }

    const printBtn = document.getElementById('printReceiptBtn');
    if (printBtn) {
        printBtn.addEventListener('click', () => window.print());
    }

    const mapRoot = document.getElementById('yktInteractiveMap');
    const mapContainer = document.getElementById('yktMapLibreCanvas');
    const inspectorList = document.getElementById('yktMapInspectorList');
    const districtBadge = document.getElementById('yktMapDistrictBadge');
    const countBadge = document.getElementById('yktMapCountBadge');
    const inspectorTitle = document.getElementById('yktMapInspectorTitle');
    const inspectorHint = document.getElementById('yktMapInspectorHint');
    const filterLink = document.getElementById('yktMapFilterLink');

    if (mapRoot && mapContainer && inspectorList) {
        if (!window.maplibregl) {
            mapContainer.innerHTML = '<div style="padding:20px;color:#fca5a5;">Не удалось загрузить модуль карты. Проверьте подключение к сети.</div>';
        } else {
            let items = [];
            let districtLabels = {};
            try {
                items = JSON.parse(mapRoot.dataset.initiatives || '[]');
                districtLabels = JSON.parse(mapRoot.dataset.districts || '{}');
            } catch (e) {
                items = [];
                districtLabels = {};
            }

            const districtCoords = {
                'tsentralny': [129.7322, 62.0281],
                'saisarsky': [129.6985, 62.0338],
                'stroitelny': [129.6890, 62.0430],
                'gagarinsky': [129.7540, 62.0750],
                'gubinsky': [129.7440, 62.0410],
                'promyshlenny': [129.7580, 62.0210],
                'oktyabrsky': [129.7190, 62.0180],
                'avtodorozhny': [129.7145, 62.0110],
                'markha': [129.6350, 62.0920],
                'kangalassy': [129.9300, 62.3250],
                'magan': [129.5450, 62.0950],
                'prigorodny': [129.6920, 61.9580],
                'tabaga': [129.6150, 61.8450],
                'tulagino': [129.8150, 62.1750],
                'tulagino-kildyamsky': [129.8150, 62.1750],
                'khatassy': [129.6750, 61.9150]
            };

            const getStyleUrl = () => isLightMode()
                ? 'https://tiles.openfreemap.org/styles/positron'
                : 'https://tiles.openfreemap.org/styles/dark';

            let map = null;
            try {
                map = new window.maplibregl.Map({
                    container: 'yktMapLibreCanvas',
                    style: getStyleUrl(),
                    center: [129.7322, 62.0355],
                    zoom: 11.2,
                    attributionControl: false
                });
            } catch (err) {
                mapContainer.innerHTML = '<div style="padding:20px;color:#fca5a5;">Не удалось инициализировать интерактивную карту. Проверьте поддержку WebGL в браузере.</div>';
            }

            if (map) {
                map.addControl(new window.maplibregl.NavigationControl({ showCompass: true }), 'top-right');
                map.on('load', () => map.resize());
                map.on('error', (err) => {
                    console.error('MapLibre runtime error:', err && err.error ? err.error : err);
                });

                let selectedDistrict = 'all';
                let activeIdeaId = null;
                let markers = [];

                const escapeHtml = (str) => String(str || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');

                const renderInspector = () => {
                    try {
                        const list = Array.isArray(items) ? items : [];
                        const filtered = selectedDistrict === 'all'
                            ? list
                            : list.filter(it => it && it.district === selectedDistrict);

                        const distName = selectedDistrict === 'all'
                            ? 'Все округа и сёла'
                            : (districtLabels[selectedDistrict] || selectedDistrict);

                        if (districtBadge) districtBadge.textContent = distName;
                        if (countBadge) countBadge.textContent = `${filtered.length} шт.`;
                        if (inspectorTitle) {
                            inspectorTitle.textContent = selectedDistrict === 'all'
                                ? 'Инициативы на карте города'
                                : `Территория: ${distName}`;
                        }
                        if (inspectorHint) {
                            inspectorHint.textContent = filtered.length > 0
                                ? 'Выберите метку на карте или карточку ниже, чтобы открыть страницу голосования.'
                                : 'На выбранной территории пока нет опубликованных инициатив.';
                        }
                        if (filterLink) {
                            if (selectedDistrict === 'all') {
                                filterLink.href = 'index.php?tab=propose';
                                filterLink.textContent = 'Предложить новую идею →';
                            } else {
                                filterLink.href = `index.php?tab=initiatives&district=${encodeURIComponent(selectedDistrict)}`;
                                filterLink.textContent = 'Открыть в каталоге по району →';
                            }
                        }

                        if (filtered.length === 0) {
                            inspectorList.innerHTML = '<div class="ykt-mini-idea"><p>По этому району пока нет активных карточек.</p></div>';
                            return;
                        }

                        inspectorList.innerHTML = filtered.map(it => {
                            const isHl = activeIdeaId === it.id ? ' is-highlighted' : '';
                            const addrHtml = it.address ? `<div class="card-addr mb-8">📍 ${escapeHtml(it.address)}</div>` : '';
                            const voteHref = Number(it.survey_id) > 0
                                ? `index.php?tab=voting&survey=${Number(it.survey_id)}`
                                : 'index.php?tab=initiatives';
                            return `
                                <div class="ykt-mini-idea${isHl}" data-idea-card="${Number(it.id) || 0}">
                                    <div class="badge-row">
                                        <span class="badge">${escapeHtml(it.district_label || it.district || '')}</span>
                                        ${it.category_label ? `<span class="badge badge-soft">${escapeHtml(it.category_label)}</span>` : ''}
                                    </div>
                                    <h4>${escapeHtml(it.title)}</h4>
                                    ${addrHtml}
                                    <div class="ykt-mini-foot">
                                        <span class="votes-count">👍 ${Number(it.votes) || 0}</span>
                                        <a href="${voteHref}" class="btn btn-blue btn-compact">Голосовать →</a>
                                    </div>
                                </div>
                            `;
                        }).join('');
                    } catch (err) {
                        console.error('renderInspector failed:', err);
                    }
                };

const renderMarkers = () => {
    try {
        markers.forEach(m => m.remove());
        markers = [];
        const list = Array.isArray(items) ? items : [];

        // Группируем инициативы по округам (district)
        const groupedByDistrict = new Map();
        list.forEach(it => {
            if (!it) return;
            const distKey = it.district || 'other';
            if (!groupedByDistrict.has(distKey)) {
                groupedByDistrict.set(distKey, []);
            }
            groupedByDistrict.get(distKey).push(it);
        });

        groupedByDistrict.forEach((distItems, distKey) => {
            const countInDistrict = distItems.length;
            const base = districtCoords[distKey] || [129.7322, 62.0355];
            const [lon, lat] = base;
            const hasSelectedItem = activeIdeaId != null && distItems.some(it => it.id === activeIdeaId);
            const isSelectedDistrict = selectedDistrict === distKey || hasSelectedItem;
            const distTitle = districtLabels[distKey] || (distItems[0] && distItems[0].district_label) || distKey;

            const el = document.createElement('button');
            el.type = 'button';
            el.className = 'ykt-ml-pin' + (isSelectedDistrict ? ' is-active' : '');
            el.textContent = String(countInDistrict);
            el.title = `${distTitle}: инициатив — ${countInDistrict}`;

            el.addEventListener('click', () => {
                selectedDistrict = distKey;
                activeIdeaId = distItems[0] ? distItems[0].id : null;
                map.flyTo({ center: [lon, lat], zoom: 13.4 });
                renderMarkers();
                renderInspector();
            });

            const marker = new window.maplibregl.Marker({ element: el })
                .setLngLat([lon, lat])
                .addTo(map);
            markers.push(marker);
        });
    } catch (err) {
        console.error('renderMarkers failed:', err);
    }
};

                document.querySelectorAll('.ykt-map-mode-btn[data-map-view]').forEach(btn => {
                    btn.addEventListener('click', () => {
                        document.querySelectorAll('.ykt-map-mode-btn[data-map-view]').forEach(b => b.classList.remove('active'));
                        btn.classList.add('active');
                        if (btn.dataset.mapView === 'city') {
                            map.flyTo({ center: [129.725, 62.032], zoom: 13.2 });
                        } else {
                            map.flyTo({ center: [129.7322, 62.0355], zoom: 11.2 });
                        }
                    });
                });

                document.querySelectorAll('.ykt-street-chip').forEach(chip => {
                    chip.addEventListener('click', () => {
                        const isSame = chip.classList.contains('is-active');
                        document.querySelectorAll('.ykt-street-chip').forEach(c => c.classList.remove('is-active'));
                        if (isSame) {
                            selectedDistrict = 'all';
                            activeIdeaId = null;
                            map.flyTo({ center: [129.7322, 62.0355], zoom: 11.2 });
                        } else {
                            chip.classList.add('is-active');
                            if (chip.dataset.district) selectedDistrict = chip.dataset.district;
                            if (chip.dataset.center) {
                                const parts = chip.dataset.center.split(',').map(Number);
                                if (parts.length === 2 && !Number.isNaN(parts[0]) && !Number.isNaN(parts[1])) {
                                    map.flyTo({ center: parts, zoom: Number(chip.dataset.zoom || 13.5) });
                                }
                            }
                        }
                        renderMarkers();
                        renderInspector();
                    });
                });

                const resetBtn = document.getElementById('yktMapResetBtn');
                if (resetBtn) {
                    resetBtn.addEventListener('click', () => {
                        selectedDistrict = 'all';
                        activeIdeaId = null;
                        document.querySelectorAll('.ykt-street-chip').forEach(c => c.classList.remove('is-active'));
                        map.flyTo({ center: [129.7322, 62.0355], zoom: 11.2 });
                        renderMarkers();
                        renderInspector();
                    });
                }

                const refreshMapStyle = () => {
                    map.setStyle(getStyleUrl());
                    map.once('style.load', () => {
                        map.resize();
                        renderMarkers();
                    });
                };

                if (btnTheme) btnTheme.addEventListener('click', refreshMapStyle);
                if (btnThemeQuick) btnThemeQuick.addEventListener('click', refreshMapStyle);

                renderMarkers();
                renderInspector();
            }
        }
    }
});


// === Виджет ИИ-поддержки (компактный и полноэкранный режимы + кнопки перехода) ===
document.addEventListener('DOMContentLoaded', () => {
    const widget = document.getElementById('aiSupportWidget');
    if (!widget) return;

    const toggleBtn = document.getElementById('aiSupportToggle');
    const expandBtn = document.getElementById('aiSupportExpand');
    const closeBtn = document.getElementById('aiSupportClose');
    const panel = document.getElementById('aiSupportPanel');
    const form = document.getElementById('aiSupportForm');
    const input = document.getElementById('aiSupportInput');
    const sendBtn = document.getElementById('aiSupportSendBtn');
    const box = document.getElementById('aiSupportMessages');
    const chips = document.getElementById('aiSupportChips');
    const csrfToken = widget.getAttribute('data-csrf') || '';

    const setFullscreen = (full) => {
        widget.classList.toggle('is-fullscreen', full);
        document.body.classList.toggle('ai-support-fs-open', full && panel && !panel.hidden);
        if (expandBtn) {
            expandBtn.setAttribute('aria-pressed', full ? 'true' : 'false');
            expandBtn.setAttribute('aria-label', full ? 'Свернуть в окно' : 'Развернуть на весь экран');
            expandBtn.setAttribute('title', full ? 'Свернуть в окно' : 'На весь экран');
            const icoExp = expandBtn.querySelector('.ico-expand');
            const icoCmp = expandBtn.querySelector('.ico-compress');
            if (icoExp) icoExp.hidden = full;
            if (icoCmp) icoCmp.hidden = !full;
        }
        if (box) box.scrollTop = box.scrollHeight;
        if (input && panel && !panel.hidden) input.focus();
    };

    const setOpen = (open) => {
        if (!panel || !toggleBtn) return;
        panel.hidden = !open;
        toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (!open) {
            document.body.classList.remove('ai-support-fs-open');
        } else {
            if (widget.classList.contains('is-fullscreen')) {
                document.body.classList.add('ai-support-fs-open');
            }
            if (input) input.focus();
        }
    };

    if (toggleBtn && panel) {
        toggleBtn.addEventListener('click', () => setOpen(panel.hidden));
    }
    if (expandBtn) {
        expandBtn.addEventListener('click', () => {
            setFullscreen(!widget.classList.contains('is-fullscreen'));
        });
    }
    if (closeBtn) {
        closeBtn.addEventListener('click', () => {
            setFullscreen(false);
            setOpen(false);
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && panel && !panel.hidden) {
            if (widget.classList.contains('is-fullscreen')) {
                setFullscreen(false);
            } else {
                setOpen(false);
            }
        }
    });

    const inferClientActions = (qText, rText) => {
        const hay = `${qText || ''} ${rText || ''}`.toLowerCase();
        const out = [];
        const pushAct = (label, url, style = 'primary') => {
            if (!out.some((x) => x.url === url)) out.push({ label, url, style });
        };
        if (/квитанц|код голоса|статус голоса/.test(hay)) {
            pushAct('Проверить квитанцию', 'receipt.php', 'primary');
        }
        if (/иде[яию]|предлож|инициатив|подать/.test(hay)) {
            pushAct('Предложить инициативу', 'index.php?tab=propose', 'primary');
            pushAct('Все инициативы', 'index.php?tab=initiatives', 'secondary');
        }
        if (/голосова|опрос|поддерж|проголос/.test(hay)) {
            pushAct('Перейти к голосованию', 'index.php?tab=voting', 'primary');
        }
        if (/войти|вход|авториз|есиа|госуслуг|sms|смс/.test(hay)) {
            pushAct('Войти через Госуслуги (ЕСИА)', 'auth_esia.php?return_to=index.php', 'primary');
            pushAct('Войти по SMS', 'auth_sms.php?return_to=index.php', 'secondary');
        }
        if (out.length === 0) {
            pushAct('Перейти к голосованию', 'index.php?tab=voting', 'primary');
            pushAct('Предложить инициативу', 'index.php?tab=propose', 'secondary');
        }
        return out.slice(0, 3);
    };

    const renderBotContent = (bubbleEl, text, actions, userQuestion = '') => {
        bubbleEl.innerHTML = '';
        const p = document.createElement('div');
        p.className = 'ai-msg-text';
        p.textContent = text;
        bubbleEl.appendChild(p);

        const finalActions = (Array.isArray(actions) && actions.length > 0)
            ? actions
            : inferClientActions(userQuestion, text);

        if (finalActions.length > 0) {
            const actWrap = document.createElement('div');
            actWrap.className = 'ai-msg-actions';
            finalActions.forEach((act) => {
                if (!act || !act.label || !act.url) return;
                const a = document.createElement('a');
                a.href = act.url;
                a.className = 'ai-action-btn ' + (act.style === 'secondary' ? 'ai-action-btn-sec' : 'ai-action-btn-pri');

                const span = document.createElement('span');
                span.textContent = act.label;
                a.appendChild(span);

                a.insertAdjacentHTML(
                    'beforeend',
                    '<svg class="svg-ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>'
                );
                actWrap.appendChild(a);
            });
            bubbleEl.appendChild(actWrap);
        }
        if (box) box.scrollTop = box.scrollHeight;
    };

    const appendMsg = (text, cls) => {
        const div = document.createElement('div');
        div.className = 'ai-msg ' + cls;
        div.textContent = text;
        if (box) {
            box.appendChild(div);
            box.scrollTop = box.scrollHeight;
        }
        return div;
    };

    const askSupport = async (questionText) => {
        const q = (questionText || '').trim();
        if (!q || !input || !sendBtn) return;
        appendMsg(q, 'ai-msg-user');
        input.value = '';
        input.disabled = true;
        sendBtn.disabled = true;
        const pending = appendMsg('Печатает ответ...', 'ai-msg-bot');

        try {
            const resp = await fetch('ai_support.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({
                    message: q,
                    csrf_token: csrfToken
                })
            });
            const data = await resp.json();
            const replyText = (data && data.reply) ? data.reply : ((data && data.error) || 'Не удалось получить ответ.');
            const actions = (data && Array.isArray(data.actions)) ? data.actions : [];
            renderBotContent(pending, replyText, actions, q);
        } catch (err) {
            pending.textContent = 'Сервис временно недоступен. Попробуйте повторить вопрос через несколько секунд.';
        } finally {
            input.disabled = false;
            sendBtn.disabled = false;
            input.focus();
        }
    };

    if (form && input) {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            askSupport(input.value);
        });
    }

    if (chips) {
        chips.querySelectorAll('.ai-chip').forEach((btn) => {
            btn.addEventListener('click', () => {
                askSupport(btn.getAttribute('data-q') || btn.textContent);
            });
        });
    }
});


// === Режим «Что, если?» и персональный разбор «А что изменится лично для меня?» ===
document.addEventListener('DOMContentLoaded', () => {
    const escHtml = (str) => {
        const d = document.createElement('div');
        d.textContent = str == null ? '' : String(str);
        return d.innerHTML;
    };

    const wfSection = document.getElementById('whatIfDistrictSection');
    if (wfSection) {
        const wfForm = document.getElementById('whatIfDistrictForm');
        const wfDist = document.getElementById('whatIfDistrict');
        const wfStreet = document.getElementById('whatIfStreet');
        const wfScenario = document.getElementById('whatIfScenario');
        const wfRunBtn = document.getElementById('whatIfRunBtn');
        const wfResult = document.getElementById('whatIfDistrictResult');
        const csrf = wfSection.getAttribute('data-csrf') || '';

        const runDistrictForecast = async () => {
            if (!wfResult) return;
            wfResult.hidden = false;
            wfResult.innerHTML = '<div class="pi-loading">ИИ анализирует активные инициативы округа и строит персональный прогноз для вашего маршрута...</div>';
            if (wfRunBtn) wfRunBtn.disabled = true;

            try {
                const resp = await fetch('ai_what_if.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrf
                    },
                    body: JSON.stringify({
                        mode: 'district_forecast',
                        district_value: wfDist ? wfDist.value : 'all',
                        street: wfStreet ? wfStreet.value.trim() : '',
                        scenario: wfScenario ? wfScenario.value.trim() : '',
                        csrf_token: csrf
                    })
                });
                const data = await resp.json();
                if (!data || !data.ok) {
                    wfResult.innerHTML = `<div class="msg msg-err">${escHtml((data && data.error) || 'Не удалось построить прогноз.')}</div>`;
                    return;
                }

                const itemsHtml = (Array.isArray(data.items) ? data.items : []).map((it) => {
                    const pct = Math.min(100, Math.round(((Number(it.votes_count) || 0) / Math.max(1, Number(it.quorum) || 50)) * 100));
                    return `
                        <article class="wf-item-card">
                            <div class="wf-item-top">
                                <img src="${escHtml(it.photo || 'assets/photos/placeholder_idea.svg')}" alt="${escHtml(it.title)}" class="wf-item-thumb">
                                <div class="wf-item-meta">
                                    <div class="badge-row mb-6">
                                        <span class="badge">${escHtml(it.district)}</span>
                                        <span class="badge badge-soft">${escHtml(it.address)}</span>
                                    </div>
                                    <h4 class="wf-item-title">${escHtml(it.title)}</h4>
                                </div>
                            </div>
                            <div class="wf-item-points">
                                <div class="wf-point">
                                    <strong>Как это коснётся лично вас:</strong>
                                    <span>${escHtml(it.personal_impact)}</span>
                                </div>
                                <div class="wf-point">
                                    <strong>Почему важно проголосовать сейчас:</strong>
                                    <span>${escHtml(it.why_vote_now)}</span>
                                </div>
                                <div class="wf-point">
                                    <strong>Результат, если проект наберёт голоса:</strong>
                                    <span>${escHtml(it.result_if_wins)}</span>
                                </div>
                            </div>
                            <div class="wf-item-foot">
                                <div class="wf-progress-wrap">
                                    <div class="bar-top">
                                        <span>Собрано голосов: <strong>${escHtml(it.votes_count)}</strong> из ${escHtml(it.quorum)}</span>
                                        <span>${pct}%</span>
                                    </div>
                                    <div class="bar-bg"><div class="bar-fill" style="width:${pct}%"></div></div>
                                </div>
                                <div class="wf-cta-row">
                                    <a href="${escHtml(it.vote_url)}" class="btn btn-blue btn-compact">Поддержать и получить квитанцию →</a>
                                    <a href="poster.php?survey=${encodeURIComponent(it.survey_id)}" target="_blank" rel="noopener" class="btn btn-line btn-compact">QR-плакат</a>
                                </div>
                            </div>
                        </article>
                    `;
                }).join('');

                wfResult.innerHTML = `
                    <div class="wf-summary-banner">
                        <h3>${escHtml(data.headline || 'Персональный прогноз готов')}</h3>
                        <p>${escHtml(data.summary || '')}</p>
                    </div>
                    <div class="wf-items-grid">${itemsHtml}</div>
                `;
            } catch (err) {
                wfResult.innerHTML = '<div class="msg msg-err">Ошибка соединения при расчёте прогноза. Попробуйте ещё раз.</div>';
            } finally {
                if (wfRunBtn) wfRunBtn.disabled = false;
            }
        };

        wfSection.querySelectorAll('.what-if-chip').forEach((chip) => {
            chip.addEventListener('click', () => {
                wfSection.querySelectorAll('.what-if-chip').forEach((c) => c.classList.remove('active'));
                chip.classList.add('active');
                if (wfScenario) {
                    wfScenario.value = chip.getAttribute('data-scenario') || chip.textContent.trim();
                }
                runDistrictForecast();
            });
        });

        if (wfForm) {
            wfForm.addEventListener('submit', (e) => {
                e.preventDefault();
                runDistrictForecast();
            });
        }
    }

    const piBox = document.getElementById('personalImpactBox');
    if (piBox) {
        const piBody = document.getElementById('personalImpactBody');
        const piScenario = document.getElementById('personalImpactScenario');
        const piStart = document.getElementById('personalImpactStartBtn');
        const piRefresh = document.getElementById('personalImpactRefreshBtn');
        const csrf = piBox.getAttribute('data-csrf') || '';
        const surveyId = Number(piBox.getAttribute('data-survey-id') || 0);
        const districtVal = piBox.getAttribute('data-district') || 'all';

        const setLoadingState = (isLoading) => {
            if (piStart) piStart.disabled = isLoading;
            if (piRefresh) piRefresh.disabled = isLoading;
        };

        const loadPersonalImpact = async () => {
            if (!piBody || !surveyId) return;
            piBody.innerHTML = '<div class="pi-loading">ИИ формирует персональный разбор изменений для вашей улицы и округа...</div>';
            setLoadingState(true);

            try {
                const resp = await fetch('ai_what_if.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrf
                    },
                    body: JSON.stringify({
                        mode: 'initiative_impact',
                        survey_id: surveyId,
                        district_value: districtVal,
                        scenario: piScenario ? piScenario.value.trim() : '',
                        csrf_token: csrf
                    })
                });
                const data = await resp.json();
                if (!data || !data.ok) {
                    piBody.innerHTML = `<div class="muted-text">${escHtml((data && data.error) || 'Не удалось загрузить разбор.')}</div>`;
                    return;
                }

                if (piStart) piStart.hidden = true;
                if (piRefresh) piRefresh.hidden = false;

                piBody.innerHTML = `
                    <div class="pi-grid">
                        <div class="pi-col">
                            <div class="pi-col-label">Что поменяется на улице / в округе</div>
                            <p>${escHtml(data.what_changes)}</p>
                        </div>
                        <div class="pi-col">
                            <div class="pi-col-label">Аргументы «за» и нюансы Якутска</div>
                            <p>${escHtml(data.pros_and_nuances)}</p>
                        </div>
                        <div class="pi-col">
                            <div class="pi-col-label">Результат после набора голосов</div>
                            <p>${escHtml(data.outcome_if_approved)}</p>
                        </div>
                    </div>
                `;
            } catch (err) {
                piBody.innerHTML = '<div class="muted-text">Не удалось обновить персональный разбор. Попробуйте нажать «Обновить разбор».</div>';
            } finally {
                setLoadingState(false);
            }
        };

        piBox.querySelectorAll('.pi-chip').forEach((chip) => {
            chip.addEventListener('click', () => {
                piBox.querySelectorAll('.pi-chip').forEach((c) => c.classList.remove('active'));
                chip.classList.add('active');
                if (piScenario) {
                    piScenario.value = chip.getAttribute('data-scen') || chip.textContent.trim();
                }
                loadPersonalImpact();
            });
        });

        if (piStart) {
            piStart.addEventListener('click', loadPersonalImpact);
        }
        if (piRefresh) {
            piRefresh.addEventListener('click', loadPersonalImpact);
        }
        if (piScenario) {
            piScenario.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    loadPersonalImpact();
                }
            });
        }
    }
});