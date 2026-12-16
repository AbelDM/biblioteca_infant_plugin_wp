/**
 * Biblioteca INFANT — JavaScript Frontend (ES6+ sin dependencias externas)
 */
(() => {
	'use strict';

	if (typeof window.bepData === 'undefined') {
		return;
	}

	const { ajaxUrl, nonce, pdfWorkerUrl, settings, icons = {}, i18n } = window.bepData;

	const escapeHtml = (str) => {
		const div = document.createElement('div');
		div.textContent = str ?? '';
		return div.innerHTML;
	};

	const formatTime = (seconds) => {
		if (!Number.isFinite(seconds) || seconds < 0) {
			return '00:00';
		}
		const mins = Math.floor(seconds / 60);
		const secs = Math.floor(seconds % 60);
		return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
	};

	const postAjax = async (action, payload = {}) => {
		const formData = new FormData();
		formData.append('action', action);
		formData.append('nonce', nonce);
		Object.entries(payload).forEach(([key, val]) => {
			formData.append(key, val ?? '');
		});

		const response = await fetch(ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: formData,
		});
		return response.json();
	};

	/* ======================================================================
	   1. Catálogo AJAX (búsqueda en tiempo real, filtros, vista y paginación)
	   ====================================================================== */
	const initCatalogs = () => {
		document.querySelectorAll('.bep-catalog').forEach((catalog) => {
			const searchInput = catalog.querySelector('.bep-search-input');
			const filterSelects = catalog.querySelectorAll('.bep-filter-select');
			const viewButtons = catalog.querySelectorAll('.bep-view-btn');
			const resetBtn = catalog.querySelector('.bep-reset-filters');
			const gridEl = catalog.querySelector('.bep-grid');
			const paginationEl = catalog.querySelector('.bep-pagination');
			const countEl = catalog.querySelector('.bep-results-count');

			let debounceTimer = null;
			let currentPage = 1;

			const getState = () => {
				const state = {
					search: searchInput ? searchInput.value.trim() : '',
					tipo: '',
					coleccion: '',
					linea: '',
					autor: '',
					year: '',
					modalidad: '',
					orderby: 'recent',
					page: currentPage,
					limite: catalog.dataset.limit || '12',
					columnas: catalog.dataset.columns || '4',
					view: catalog.dataset.view || 'grid',
				};
				filterSelects.forEach((sel) => {
					state[sel.dataset.filter] = sel.value === '__all__' ? '' : sel.value;
				});
				return state;
			};

			const toggleResetButton = (state) => {
				if (!resetBtn) return;
				const hasFilters = Boolean(
					state.search || state.tipo || state.coleccion || state.linea || state.autor || state.year || state.modalidad || state.orderby !== 'recent'
				);
				resetBtn.style.display = hasFilters ? 'inline-block' : 'none';
			};

			const fetchCatalog = async (page = 1) => {
				currentPage = page;
				const state = getState();
				toggleResetButton(state);
				gridEl.classList.add('is-loading');

				try {
					const result = await postAjax('bep_filter_publications', state);
					if (result && result.success) {
						gridEl.innerHTML = result.data.html;
						paginationEl.innerHTML = result.data.pagination;
						if (countEl) {
							const total = Number(result.data.total || 0);
							countEl.innerHTML = `<strong>${total}</strong> ${total === 1 ? 'publicación encontrada' : 'publicaciones encontradas'}`;
						}
					}
				} catch {
					gridEl.innerHTML = `<div class="bep-empty-state"><p>${escapeHtml(i18n.errorGeneric)}</p></div>`;
				} finally {
					gridEl.classList.remove('is-loading');
				}
			};

			if (searchInput) {
				searchInput.addEventListener('input', () => {
					clearTimeout(debounceTimer);
					debounceTimer = setTimeout(() => fetchCatalog(1), 320);
				});
			}

			filterSelects.forEach((sel) => {
				sel.addEventListener('change', () => {
					if (sel.value === '__all__') {
						sel.selectedIndex = 0;
					}
					fetchCatalog(1);
				});
			});

			viewButtons.forEach((btn) => {
				btn.addEventListener('click', () => {
					const view = btn.dataset.view === 'list' ? 'list' : 'grid';
					catalog.dataset.view = view;
					viewButtons.forEach((b) => b.classList.toggle('is-active', b === btn));
					gridEl.classList.toggle('bep-view-list', view === 'list');
					gridEl.classList.toggle('bep-view-grid', view === 'grid');
				});
			});

			if (resetBtn) {
				resetBtn.addEventListener('click', () => {
					if (searchInput) searchInput.value = '';
					filterSelects.forEach((sel) => {
						if (sel.dataset.filter === 'orderby') {
							sel.value = 'recent';
						} else {
							sel.selectedIndex = 0;
						}
					});
					fetchCatalog(1);
				});
			}

			paginationEl.addEventListener('click', (event) => {
				const btn = event.target.closest('.bep-page-btn');
				if (!btn) return;
				const nextPage = parseInt(btn.dataset.page || '1', 10);
				fetchCatalog(nextPage);
				catalog.scrollIntoView({ behavior: 'smooth', block: 'start' });
			});
		});
	};

	/* ======================================================================
	   2. Reproductor de Audio HTML5 Personalizado (1x-2x, barra, ±15s)
	   ====================================================================== */
	const initAudioPlayer = (container) => {
		if (!container || container.dataset.bepAudioInit === '1') {
			return;
		}
		container.dataset.bepAudioInit = '1';

		const audio = container.querySelector('audio');
		const playBtn = container.querySelector('[data-toggle-play]');
		const range = container.querySelector('.bep-audio-range');
		const timeCurrent = container.querySelector('.bep-time-current');
		const timeTotal = container.querySelector('.bep-time-total');
		const speedBtns = container.querySelectorAll('.bep-speed-btn');
		const skipBtns = container.querySelectorAll('[data-skip]');

		if (!audio || !playBtn) return;

		const updatePlayIcon = () => {
			playBtn.innerHTML = audio.paused ? '&#9654;' : '&#10074;&#10074;';
			playBtn.setAttribute('aria-label', audio.paused ? i18n.play : i18n.pause);
		};

		playBtn.addEventListener('click', () => {
			if (audio.paused) {
				audio.play().catch(() => {});
			} else {
				audio.pause();
			}
			updatePlayIcon();
		});

		audio.addEventListener('play', updatePlayIcon);
		audio.addEventListener('pause', updatePlayIcon);
		audio.addEventListener('ended', updatePlayIcon);

		audio.addEventListener('loadedmetadata', () => {
			if (timeTotal) timeTotal.textContent = formatTime(audio.duration);
		});

		audio.addEventListener('timeupdate', () => {
			if (timeCurrent) timeCurrent.textContent = formatTime(audio.currentTime);
			if (range && Number.isFinite(audio.duration) && audio.duration > 0) {
				range.value = String((audio.currentTime / audio.duration) * 100);
			}
		});

		if (range) {
			range.addEventListener('input', () => {
				if (Number.isFinite(audio.duration) && audio.duration > 0) {
					audio.currentTime = (parseFloat(range.value) / 100) * audio.duration;
				}
			});
		}

		speedBtns.forEach((btn) => {
			btn.addEventListener('click', () => {
				const rate = parseFloat(btn.dataset.speed || '1');
				audio.playbackRate = rate;
				speedBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
			});
		});

		skipBtns.forEach((btn) => {
			btn.addEventListener('click', () => {
				const delta = parseFloat(btn.dataset.skip || '0');
				const target = Math.max(0, Math.min(audio.duration || Infinity, audio.currentTime + delta));
				audio.currentTime = target;
			});
		});
	};

	const buildAudioPlayerHtml = (audioUrl) => `
		<div class="bep-audio-player" data-bep-audio-player>
			<div class="bep-audio-header">
				<span class="bep-audio-title">Audiolibro integrado</span>
				<div class="bep-audio-speeds">
					<button type="button" class="bep-speed-btn is-active" data-speed="1">1x</button>
					<button type="button" class="bep-speed-btn" data-speed="1.25">1.25x</button>
					<button type="button" class="bep-speed-btn" data-speed="1.5">1.5x</button>
					<button type="button" class="bep-speed-btn" data-speed="2">2x</button>
				</div>
			</div>
			<div class="bep-audio-controls">
				<button type="button" class="bep-audio-btn" data-skip="-15">-15s</button>
				<button type="button" class="bep-audio-play" data-toggle-play aria-label="${escapeHtml(i18n.play)}">&#9654;</button>
				<button type="button" class="bep-audio-btn" data-skip="15">+15s</button>
				<div class="bep-audio-progress-wrap">
					<input type="range" class="bep-audio-range" min="0" max="100" value="0" step="0.1">
					<div class="bep-audio-times">
						<span class="bep-time-current">00:00</span>
						<span class="bep-time-total">00:00</span>
					</div>
				</div>
			</div>
			<audio preload="metadata" src="${escapeHtml(audioUrl)}"></audio>
		</div>
	`;

	/* ======================================================================
	   3. Visor de Galería de Páginas / Viñetas (flechas y zoom)
	   ====================================================================== */
	const initGalleryReader = (container) => {
		if (!container || container.dataset.bepGalleryInit === '1') {
			return;
		}
		container.dataset.bepGalleryInit = '1';

		let images = [];
		try {
			images = JSON.parse(container.dataset.images || '[]');
		} catch {
			images = [];
		}
		if (!images.length) return;

		const imgEl = container.querySelector('[data-gallery-img]');
		const counterEl = container.querySelector('[data-gallery-counter]');
		const prevBtn = container.querySelector('[data-gallery-prev]');
		const nextBtn = container.querySelector('[data-gallery-next]');
		const zoomInBtn = container.querySelector('[data-gallery-zoom-in]');
		const zoomOutBtn = container.querySelector('[data-gallery-zoom-out]');
		const zoomResetBtn = container.querySelector('[data-gallery-zoom-reset]');

		let index = 0;
		let scale = 1;

		const renderPage = () => {
			const current = images[index];
			if (imgEl && current) {
				imgEl.src = current.full;
				imgEl.alt = current.alt || '';
				imgEl.style.transform = `scale(${scale})`;
			}
			if (counterEl) {
				counterEl.textContent = `${index + 1} / ${images.length}`;
			}
			if (zoomResetBtn) {
				zoomResetBtn.textContent = `${Math.round(scale * 100)}%`;
			}
		};

		if (prevBtn) {
			prevBtn.addEventListener('click', () => {
				index = (index - 1 + images.length) % images.length;
				renderPage();
			});
		}
		if (nextBtn) {
			nextBtn.addEventListener('click', () => {
				index = (index + 1) % images.length;
				renderPage();
			});
		}
		if (zoomInBtn) {
			zoomInBtn.addEventListener('click', () => {
				scale = Math.min(2.5, +(scale + 0.25).toFixed(2));
				renderPage();
			});
		}
		if (zoomOutBtn) {
			zoomOutBtn.addEventListener('click', () => {
				scale = Math.max(0.75, +(scale - 0.25).toFixed(2));
				renderPage();
			});
		}
		if (zoomResetBtn) {
			zoomResetBtn.addEventListener('click', () => {
				scale = 1;
				renderPage();
			});
		}
	};

	/* ======================================================================
	   3B. Lector PDF.js Local (Modo Libro, Modo Noche, Búsqueda, Fullscreen)
	   ====================================================================== */
	const buildPdfJsMarkup = (pdfUrl) => {
		const isNight = Boolean(settings && Number(settings.pdf_night_default) === 1);
		const isSpread = Boolean(settings && Number(settings.pdf_spread_default) === 1);
		return `
			<div class="bep-pdfjs-reader ${isNight ? 'is-night' : ''}" data-bep-pdfjs data-pdf-url="${escapeHtml(pdfUrl)}" data-spread="${isSpread ? '1' : '0'}">
				<div class="bep-pdfjs-toolbar">
					<div class="bep-pdfjs-group">
						<button type="button" class="bep-pdfjs-btn" data-pdf-prev>&laquo;</button>
						<span class="bep-pdfjs-page-info">
							<input type="number" class="bep-pdfjs-page-input" data-pdf-page-input min="1" value="1">
							<span>/ <strong data-pdf-total>1</strong></span>
						</span>
						<button type="button" class="bep-pdfjs-btn" data-pdf-next>&raquo;</button>
					</div>
					<div class="bep-pdfjs-group bep-pdfjs-search-group">
						<input type="search" class="bep-pdfjs-search-input" data-pdf-search-input placeholder="Buscar en el PDF...">
						<button type="button" class="bep-pdfjs-btn" data-pdf-search-btn>Buscar</button>
						<span class="bep-pdfjs-search-status" data-pdf-search-status></span>
					</div>
					<div class="bep-pdfjs-group">
						<button type="button" class="bep-pdfjs-btn" data-pdf-zoom-out>-</button>
						<button type="button" class="bep-pdfjs-btn" data-pdf-zoom-reset>100%</button>
						<button type="button" class="bep-pdfjs-btn" data-pdf-zoom-in>+</button>
						<button type="button" class="bep-pdfjs-btn ${isSpread ? 'is-active' : ''}" data-pdf-spread>Libro</button>
						<button type="button" class="bep-pdfjs-btn ${isNight ? 'is-active' : ''}" data-pdf-night>Noche</button>
						<button type="button" class="bep-pdfjs-btn" data-pdf-fullscreen>&#x26F6;</button>
					</div>
				</div>
				<div class="bep-pdfjs-stage" data-pdf-stage>
					<div class="bep-pdfjs-status" data-pdf-status>${escapeHtml(i18n.pdfLoading || 'Cargando PDF...')}</div>
					<div class="bep-pdfjs-pages" data-pdf-pages></div>
				</div>
			</div>
		`;
	};

	const initPdfJsReader = (container) => {
		if (!container || container.dataset.bepPdfInit === '1') {
			return;
		}
		container.dataset.bepPdfInit = '1';

		const pdfUrl = container.dataset.pdfUrl;
		if (!pdfUrl || typeof window.pdfjsLib === 'undefined') {
			return;
		}

		if (pdfWorkerUrl && window.pdfjsLib.GlobalWorkerOptions) {
			window.pdfjsLib.GlobalWorkerOptions.workerSrc = pdfWorkerUrl;
		}

		const statusEl = container.querySelector('[data-pdf-status]');
		const pagesEl = container.querySelector('[data-pdf-pages]');
		const pageInput = container.querySelector('[data-pdf-page-input]');
		const totalEl = container.querySelector('[data-pdf-total]');
		const prevBtn = container.querySelector('[data-pdf-prev]');
		const nextBtn = container.querySelector('[data-pdf-next]');
		const zoomInBtn = container.querySelector('[data-pdf-zoom-in]');
		const zoomOutBtn = container.querySelector('[data-pdf-zoom-out]');
		const zoomResetBtn = container.querySelector('[data-pdf-zoom-reset]');
		const spreadBtn = container.querySelector('[data-pdf-spread]');
		const nightBtn = container.querySelector('[data-pdf-night]');
		const fsBtn = container.querySelector('[data-pdf-fullscreen]');
		const searchInput = container.querySelector('[data-pdf-search-input]');
		const searchBtn = container.querySelector('[data-pdf-search-btn]');
		const searchStatus = container.querySelector('[data-pdf-search-status]');

		let pdfDoc = null;
		let currentPage = 1;
		let maxAllowedPages = 0;
		const configuredMaxPages = parseInt(container.dataset.maxPages || '0', 10);
		const buyUrl = container.dataset.buyUrl || '';
		const buyText = container.dataset.buyText || 'ADQUIRIR';
		let zoom = 1.15;
		let spreadMode = container.dataset.spread === '1' && window.innerWidth >= 900;
		let rendering = false;
		let searchMatches = [];
		let searchMatchIdx = 0;

		if (spreadMode) {
			container.classList.add('is-spread');
		}

		const renderSingleCanvas = async (pageNum) => {
			const page = await pdfDoc.getPage(pageNum);
			const viewport = page.getViewport({ scale: zoom });
			const canvas = document.createElement('canvas');
			const ctx = canvas.getContext('2d');
			const dpr = Math.min(window.devicePixelRatio || 1, 2);
			canvas.width = Math.floor(viewport.width * dpr);
			canvas.height = Math.floor(viewport.height * dpr);
			canvas.style.width = `${Math.floor(viewport.width)}px`;
			ctx.scale(dpr, dpr);
			await page.render({ canvasContext: ctx, viewport }).promise;
			return canvas;
		};

		const renderView = async () => {
			if (!pdfDoc || rendering) return;
			rendering = true;
			pagesEl.innerHTML = '';

			try {
				const pagesToRender = [currentPage];
				if (spreadMode && currentPage + 1 <= maxAllowedPages) {
					pagesToRender.push(currentPage + 1);
				}

				for (const pNum of pagesToRender) {
					const canvas = await renderSingleCanvas(pNum);
					pagesEl.appendChild(canvas);
				}

				// Si es muestra de pago y se llega al límite (ej. pág. 3), muestra invitación de compra.
				const oldCta = container.querySelector('.bep-pdfjs-preview-cta');
				if (oldCta) oldCta.remove();
				if (configuredMaxPages > 0 && pdfDoc.numPages > maxAllowedPages && pagesToRender[pagesToRender.length - 1] >= maxAllowedPages) {
					const cta = document.createElement('div');
					cta.className = 'bep-pdfjs-preview-cta';
					cta.innerHTML = `
						<p>Fin de la muestra gratuita (${maxAllowedPages} de ${pdfDoc.numPages} páginas). Adquiere la publicación completa para continuar leyendo.</p>
						${buyUrl ? `<a href="${escapeHtml(buyUrl)}" target="_blank" rel="noopener noreferrer" class="bep-btn bep-btn--primary">${escapeHtml(buyText)}</a>` : ''}
					`;
					pagesEl.parentElement.appendChild(cta);
				}

				if (pageInput) pageInput.value = String(currentPage);
				if (zoomResetBtn) zoomResetBtn.textContent = `${Math.round((zoom / 1.15) * 100)}%`;
			} finally {
				rendering = false;
			}
		};

		const step = () => (spreadMode ? 2 : 1);

		if (prevBtn) {
			prevBtn.addEventListener('click', () => {
				if (!pdfDoc) return;
				currentPage = Math.max(1, currentPage - step());
				renderView();
			});
		}

		if (nextBtn) {
			nextBtn.addEventListener('click', () => {
				if (!pdfDoc) return;
				currentPage = Math.min(maxAllowedPages, currentPage + step());
				renderView();
			});
		}

		if (pageInput) {
			pageInput.addEventListener('change', () => {
				if (!pdfDoc) return;
				const target = Math.max(1, Math.min(maxAllowedPages, parseInt(pageInput.value || '1', 10)));
				currentPage = target;
				renderView();
			});
		}

		if (zoomInBtn) {
			zoomInBtn.addEventListener('click', () => {
				zoom = Math.min(2.6, +(zoom + 0.2).toFixed(2));
				renderView();
			});
		}

		if (zoomOutBtn) {
			zoomOutBtn.addEventListener('click', () => {
				zoom = Math.max(0.6, +(zoom - 0.2).toFixed(2));
				renderView();
			});
		}

		if (zoomResetBtn) {
			zoomResetBtn.addEventListener('click', () => {
				zoom = 1.15;
				renderView();
			});
		}

		if (spreadBtn) {
			spreadBtn.addEventListener('click', () => {
				spreadMode = !spreadMode;
				spreadBtn.classList.toggle('is-active', spreadMode);
				container.classList.toggle('is-spread', spreadMode);
				renderView();
			});
		}

		if (nightBtn) {
			nightBtn.addEventListener('click', () => {
				const night = container.classList.toggle('is-night');
				nightBtn.classList.toggle('is-active', night);
			});
		}

		if (fsBtn) {
			fsBtn.addEventListener('click', () => {
				if (document.fullscreenElement === container) {
					document.exitFullscreen?.();
				} else {
					container.requestFullscreen?.();
				}
			});
		}

		const runPdfSearch = async () => {
			if (!pdfDoc || !searchInput) return;
			const query = searchInput.value.trim().toLowerCase();
			if (!query) {
				if (searchStatus) searchStatus.textContent = '';
				searchMatches = [];
				return;
			}

			// Si es la misma consulta, salta a la siguiente coincidencia.
			if (searchMatches.length && searchInput.dataset.lastQuery === query) {
				searchMatchIdx = (searchMatchIdx + 1) % searchMatches.length;
				currentPage = searchMatches[searchMatchIdx];
				if (searchStatus) searchStatus.textContent = `${searchMatchIdx + 1}/${searchMatches.length} (pág. ${currentPage})`;
				renderView();
				return;
			}

			if (searchStatus) searchStatus.textContent = '...';
			searchMatches = [];
			searchMatchIdx = 0;
			searchInput.dataset.lastQuery = query;

			for (let p = 1; p <= maxAllowedPages; p += 1) {
				const page = await pdfDoc.getPage(p);
				const textContent = await page.getTextContent();
				const fullText = textContent.items.map((item) => item.str || '').join(' ').toLowerCase();
				if (fullText.includes(query)) {
					searchMatches.push(p);
				}
			}

			if (searchMatches.length) {
				currentPage = searchMatches[0];
				if (searchStatus) searchStatus.textContent = `1/${searchMatches.length} (pág. ${currentPage})`;
				renderView();
			} else if (searchStatus) {
				searchStatus.textContent = i18n.pdfSearchEmpty || 'Sin coincidencias';
			}
		};

		if (searchBtn) searchBtn.addEventListener('click', runPdfSearch);
		if (searchInput) {
			searchInput.addEventListener('keydown', (e) => {
				if (e.key === 'Enter') {
					e.preventDefault();
					runPdfSearch();
				}
			});
		}

		window.pdfjsLib
			.getDocument({ url: pdfUrl, withCredentials: true, httpHeaders: { 'X-BEP-Reader': '1' } })
			.promise.then((doc) => {
				pdfDoc = doc;
				maxAllowedPages = configuredMaxPages > 0 ? Math.min(doc.numPages, configuredMaxPages) : doc.numPages;
				if (statusEl) statusEl.style.display = 'none';
				if (totalEl) totalEl.textContent = String(maxAllowedPages);
				if (pageInput) pageInput.max = String(maxAllowedPages);
				renderView();
			})
			.catch(() => {
				const backupEmbed = container.dataset.backupEmbed || '';
				const backupUrl = container.dataset.backupUrl || '';
				if (backupEmbed && pagesEl) {
					if (statusEl) statusEl.style.display = 'none';
					pagesEl.style.width = '100%';
					pagesEl.innerHTML = `<iframe src="${escapeHtml(backupEmbed)}" style="width:100%;height:70vh;min-height:460px;border:0;border-radius:6px;background:#fff;" allow="autoplay" loading="lazy"></iframe>`;
				} else if (backupUrl && statusEl) {
					statusEl.innerHTML = `<p style="margin:0 0 10px;">${escapeHtml(i18n.pdfError || 'No se pudo cargar el PDF local.')}</p><a href="${escapeHtml(backupUrl)}" target="_blank" rel="noopener noreferrer" class="bep-btn bep-btn--primary">Abrir documento desde servidor de respaldo</a>`;
				} else if (statusEl) {
					statusEl.textContent = i18n.pdfError || 'No se pudo cargar el PDF.';
				}
			});
	};

	/* ======================================================================
	   4. Validación de Contraseña vía AJAX (en Modal y Página Individual)
	   ====================================================================== */
	const bindPasswordForms = (root = document) => {
		root.querySelectorAll('.bep-password-form').forEach((form) => {
			if (form.dataset.bepBound === '1') return;
			form.dataset.bepBound = '1';

			form.addEventListener('submit', async (event) => {
				event.preventDefault();
				const box = form.closest('[data-bep-password-box]');
				const feedback = box.querySelector('.bep-password-feedback');
				const unlockedSlot = box.querySelector('.bep-unlocked-actions');
				const input = form.querySelector('input[name="password"]');
				const password = input ? input.value.trim() : '';
				const postId = form.dataset.postId;

				if (!password) {
					feedback.textContent = i18n.passwordRequired;
					feedback.className = 'bep-password-feedback is-error';
					return;
				}

				feedback.textContent = '...';
				feedback.className = 'bep-password-feedback';

				try {
					const result = await postAjax('bep_verify_password', { post_id: postId, password });
					if (!result || !result.success) {
						feedback.textContent = (result && result.data && result.data.message) || i18n.passwordInvalid;
						feedback.className = 'bep-password-feedback is-error';
						return;
					}

					feedback.textContent = i18n.passwordUnlocked;
					feedback.className = 'bep-password-feedback is-success';
					form.style.display = 'none';

					let buttonsHtml = '';
					if (result.data.download_url) {
						buttonsHtml += `<a href="${escapeHtml(result.data.download_url)}" class="bep-btn bep-btn--primary">${escapeHtml(i18n.downloadNow)}</a>`;
					}
					if (result.data.pdf_view_url) {
						buttonsHtml += `<a href="${escapeHtml(result.data.pdf_view_url)}" target="_blank" rel="noopener noreferrer" class="bep-btn bep-btn--outline">Abrir PDF</a>`;
					}
					unlockedSlot.innerHTML = buttonsHtml;
					unlockedSlot.style.display = 'flex';

					if (result.data.audio_url) {
						const audioSlot = root.querySelector('[data-bep-audio-slot]') || document.querySelector('[data-bep-audio-slot]');
						if (audioSlot) {
							audioSlot.innerHTML = buildAudioPlayerHtml(result.data.audio_url);
							initAudioPlayer(audioSlot.querySelector('[data-bep-audio-player]'));
						}
					}
				} catch {
					feedback.textContent = i18n.errorGeneric;
					feedback.className = 'bep-password-feedback is-error';
				}
			});
		});
	};

	/* ======================================================================
	   5. Modal de Vista Rápida, Ficha Bibliográfica, Lector y Reproductor
	   ====================================================================== */
	const modal = document.getElementById('bep-modal');
	const modalBody = document.getElementById('bep-modal-body');

	const closeModal = () => {
		if (!modal) return;
		modal.querySelectorAll('audio').forEach((a) => a.pause());
		modal.classList.remove('is-open');
		modal.setAttribute('aria-hidden', 'true');
		document.body.style.overflow = '';
	};

	const buildBiblioRows = (d) => {
		const rows = [
			['Autor', d.author],
			['Co-autor', d.coauthor],
			['Tipo', (d.tipos || []).join(', ')],
			['Derechos de Edición', d.publisher],
			['Año', d.year],
			['Páginas', d.pages_duration],
			['País', d.country],
			['Idioma', d.language],
			['Tamaño', d.dimensions],
			['Peso', d.physical_weight || d.file_size],
			['Ejemplares', d.edition],
			['Cuidado de la Edición', d.edition_care],
			['Revisión de textos', d.text_review],
			['Dirección Ejecutiva', d.executive_direction],
			['Diseño', d.design],
			['Ilustración', d.illustration],
			['Fotografías', d.photographs],
			['Elaboración', d.elaboration],
			['Ponencias', d.presentations],
			['Historias de vida', d.life_stories],
			['Transcripción', d.transcription],
			['Proyecto', d.project],
			['Coordinación del Proyecto', d.project_coordination],
			['Coordinadora de la investigación', d.research_coordinator],
			['Equipo de Investigación', d.research_team],
			['Equipo de Colaboradores', d.collaborators_team],
			['Con el apoyo de', d.with_support],
			['Con el auspicio de', d.with_sponsorship],
			['Versión', d.version],
			['Impresión / Imprenta', d.printing],
			['ISBN / Código', d.isbn],
		].filter(([, val]) => val && String(val).trim() !== '');

		return rows
			.map(([label, val]) => `<div class="bep-specs-row"><dt>${escapeHtml(label)}</dt><dd>${escapeHtml(val)}</dd></div>`)
			.join('');
	};

	const formatPagesText = (raw) => {
		const txt = String(raw || '').trim();
		if (!txt) return '';
		if (/^\d+$/.test(txt)) {
			const n = parseInt(txt, 10);
			return `${n} ${n === 1 ? 'página' : 'páginas'}`;
		}
		return txt;
	};

	const renderModalContent = (d, focusPassword = false) => {
		const viewIcon = icons.view || '';
		const dlIcon = icons.download || '';
		const buyIcon = icons.buy || '';
		const pagesFormatted = formatPagesText(d.pages_duration);

		let actionBlock = '';
		if (d.modality === 'paid') {
			const oldPrice = d.discount_percent > 0 ? `<span class="bep-price-old">${escapeHtml(d.price_regular_fmt)}</span>` : '';
			const savePill = d.discount_percent > 0 ? `<span class="bep-price-save">-${escapeHtml(String(d.discount_percent))}%</span>` : '';
			const stockBadge = d.has_stock_control
				? d.is_out_of_stock
					? `<span class="bep-stock-badge bep-stock-badge--out">Agotado</span>`
					: `<span class="bep-stock-badge bep-stock-badge--in">Stock disponible: ${escapeHtml(String(d.stock))}</span>`
				: '';
			const buyBtn = d.is_out_of_stock
				? `<span class="bep-btn bep-btn--disabled bep-btn--buy-modal" aria-disabled="true">Agotado</span>`
				: d.buy_url
					? `<a href="${escapeHtml(d.buy_url)}" target="_blank" rel="noopener noreferrer" class="bep-btn bep-btn--primary bep-btn--buy bep-btn--buy-modal bep-track-buy" data-post-id="${d.id}">${buyIcon}${escapeHtml(d.buy_text || 'ADQUIRIR')}</a>`
					: '';
			actionBlock = `
				<div class="bep-price-stock-row" style="margin:14px 0;">
					<div class="bep-price-block bep-price-block--lg">
						${oldPrice}
						<span class="bep-price-current">${escapeHtml(d.effective_price_fmt || 'Consultar')}</span>
						${savePill}
					</div>
					${stockBadge}
				</div>
				<div class="bep-action-row">
					${buyBtn}
					<a href="${escapeHtml(d.permalink)}" class="bep-btn bep-btn--outline bep-btn--view-full-modal">${viewIcon}Ver publicación completa</a>
				</div>
			`;
		} else if (d.password_protected && focusPassword) {
			actionBlock = `
				<div class="bep-password-box" data-bep-password-box data-post-id="${d.id}" style="margin:14px 0;">
					<p class="bep-password-notice">Esta publicación está protegida con contraseña. Ingrésala para descargar.</p>
					<form class="bep-password-form" data-post-id="${d.id}">
						<input type="password" name="password" class="bep-input" placeholder="Contraseña..." required>
						<button type="submit" class="bep-btn bep-btn--primary">Desbloquear</button>
					</form>
					<div class="bep-password-feedback" aria-live="polite"></div>
					<div class="bep-unlocked-actions" style="display:none;"></div>
				</div>
				<div class="bep-action-row">
					<a href="${escapeHtml(d.permalink)}" class="bep-btn bep-btn--outline">${viewIcon}Ver publicación completa</a>
				</div>
			`;
		} else {
			const dlBtn = d.download_url
				? `<a href="${escapeHtml(d.download_url)}" class="bep-btn bep-btn--outline">${dlIcon}${escapeHtml(i18n.downloadNow)}</a>`
				: '';
			actionBlock = `
				<div class="bep-action-row" style="margin-top:18px;">
					<a href="${escapeHtml(d.permalink)}" class="bep-btn bep-btn--primary">${viewIcon}Ver publicación completa</a>
					${dlBtn}
				</div>
			`;
		}

		// Datos relevantes de la ficha bibliográfica para el popup de Vista Rápida.
		const relevantBiblio = [
			['Autor', d.author],
			['Derechos de Edición', d.publisher],
			['Año', d.year],
			['Páginas', pagesFormatted],
			['Idioma', d.language],
			['Versión', d.version],
			['Ejemplares', d.edition],
		].filter(([, val]) => val && String(val).trim() !== '');

		const relevantHtml = relevantBiblio.length
			? `<dl class="bep-modal-biblio-mini">${relevantBiblio
					.map(([k, v]) => `<div><dt>${escapeHtml(k)}:</dt><dd>${escapeHtml(v)}</dd></div>`)
					.join('')}</dl>`
			: '';

		// Etiquetas en Vista Rápida (sin repetir el año porque ya se muestra en el resumen bibliográfico).
		const tiposHtml = (d.tipos || []).map((t) => `<span class="bep-pill-type">${escapeHtml(t)}</span>`).join('');
		const lineasHtml = (d.lineas_accion || []).map((l) => `<span class="bep-pill-linea">${escapeHtml(l.name || l)}</span>`).join('');
		const extraMeta = [
			d.version ? `<span class="bep-pill-version">${escapeHtml(d.version)}</span>` : '',
			pagesFormatted ? `<span class="bep-meta-chip">${escapeHtml(pagesFormatted)}</span>` : '',
		].filter(Boolean).join('');

		modalBody.innerHTML = `
			<div class="bep-modal-layout bep-modal-layout--simple">
				<div class="bep-modal-cover">
					${d.cover_url ? `<img src="${escapeHtml(d.cover_url)}" alt="${escapeHtml(d.title)}">` : `<div class="bep-cover-placeholder"><span>${escapeHtml(d.title)}</span></div>`}
				</div>
				<div class="bep-modal-info">
					<div class="bep-modal-tags-row">
						${tiposHtml}
						${lineasHtml}
						${extraMeta}
					</div>
					<h2 id="bep-modal-title" class="bep-modal-title">${escapeHtml(d.title)}</h2>
					${d.subtitle ? `<p class="bep-modal-subtitle">${escapeHtml(d.subtitle)}</p>` : ''}
					${d.excerpt ? `<p class="bep-modal-excerpt">${escapeHtml(d.excerpt)}</p>` : ''}
					${relevantHtml}
					${actionBlock}
				</div>
			</div>
		`;

		bindPasswordForms(modalBody);

		if (focusPassword) {
			const pwInput = modalBody.querySelector('input[name="password"]');
			if (pwInput) pwInput.focus();
		}
	};

	const openQuickView = async (postId, focusPassword = false) => {
		if (!modal || !modalBody) return;
		modal.classList.add('is-open');
		modal.setAttribute('aria-hidden', 'false');
		document.body.style.overflow = 'hidden';
		modalBody.innerHTML = '<div class="bep-loader"><span></span></div>';

		try {
			const result = await postAjax('bep_get_publication_modal', { post_id: postId });
			if (result && result.success) {
				renderModalContent(result.data, focusPassword);
			} else {
				modalBody.innerHTML = `<p>${escapeHtml(i18n.errorGeneric)}</p>`;
			}
		} catch {
			modalBody.innerHTML = `<p>${escapeHtml(i18n.errorGeneric)}</p>`;
		}
	};

	/* ======================================================================
	   6. Eventos globales (Modal, Lightbox de portada, Copiar APA, Tracking)
	   ====================================================================== */
	const lightbox = document.getElementById('bep-lightbox');
	const lightboxImg = document.getElementById('bep-lightbox-img');
	const biblioModal = document.getElementById('bep-biblio-modal');
	const downloadModal = document.getElementById('bep-download-modal');
	const sharePopover = document.getElementById('bep-share-popover');
	let currentShareUrl = '';
	let currentSharePostId = '';

	const trackShare = (postId) => {
		if (!postId) return;
		postAjax('bep_track_event', { post_id: postId, event: 'share' })
			.then((res) => {
				if (res && res.success && res.data && typeof res.data.count !== 'undefined') {
					document.querySelectorAll(`[data-bep-share-count="${postId}"]`).forEach((el) => {
						el.textContent = String(res.data.count);
					});
				}
			})
			.catch(() => {});
	};

	const closeSharePopover = () => {
		if (!sharePopover) return;
		sharePopover.classList.remove('is-open');
		sharePopover.setAttribute('aria-hidden', 'true');
	};

	const closeLightbox = () => {
		if (!lightbox) return;
		lightbox.classList.remove('is-open');
		lightbox.setAttribute('aria-hidden', 'true');
		if (lightboxImg) lightboxImg.src = '';
		document.body.style.overflow = '';
	};

	const closeBiblioModal = () => {
		if (!biblioModal) return;
		biblioModal.classList.remove('is-open');
		biblioModal.setAttribute('aria-hidden', 'true');
		document.body.style.overflow = '';
	};

	const closeDownloadModal = () => {
		if (!downloadModal) return;
		downloadModal.classList.remove('is-open');
		downloadModal.setAttribute('aria-hidden', 'true');
		document.body.style.overflow = '';
	};

	document.addEventListener('click', (event) => {
		const shareBtn = event.target.closest('[data-bep-share-trigger]');
		if (shareBtn && sharePopover) {
			event.preventDefault();
			event.stopPropagation();
			const url = shareBtn.dataset.shareUrl || window.location.href;
			const title = shareBtn.dataset.shareTitle || document.title;
			currentShareUrl = url;
			currentSharePostId = shareBtn.dataset.postId || '';

			const encUrl = encodeURIComponent(url);
			const encTitle = encodeURIComponent(title);

			const wa = sharePopover.querySelector('[data-share-net="whatsapp"]');
			const fb = sharePopover.querySelector('[data-share-net="facebook"]');
			const x = sharePopover.querySelector('[data-share-net="x"]');
			const li = sharePopover.querySelector('[data-share-net="linkedin"]');

			if (wa) wa.href = `https://wa.me/?text=${encTitle}%20${encUrl}`;
			if (fb) fb.href = `https://www.facebook.com/sharer/sharer.php?u=${encUrl}`;
			if (x) x.href = `https://twitter.com/intent/tweet?text=${encTitle}&url=${encUrl}`;
			if (li) li.href = `https://www.linkedin.com/sharing/share-offsite/?url=${encUrl}`;

			sharePopover.classList.add('is-open');
			sharePopover.setAttribute('aria-hidden', 'false');

			const rect = shareBtn.getBoundingClientRect();
			const popW = sharePopover.offsetWidth || 170;
			const popH = sharePopover.offsetHeight || 190;
			const left = Math.max(10, Math.min(window.innerWidth - popW - 10, rect.right - popW));
			const top = rect.bottom + popH + 10 > window.innerHeight ? Math.max(10, rect.top - popH - 6) : rect.bottom + 6;
			sharePopover.style.left = `${left}px`;
			sharePopover.style.top = `${top}px`;
			return;
		}

		const popNetLink = event.target.closest('#bep-share-popover a[data-share-net]');
		if (popNetLink) {
			trackShare(currentSharePostId);
			closeSharePopover();
			return;
		}

		const copyPop = event.target.closest('[data-share-net="copy"]');
		if (copyPop) {
			trackShare(currentSharePostId);
			navigator.clipboard?.writeText(currentShareUrl || window.location.href).then(() => {
				const labelEl = copyPop.querySelector('span') || copyPop;
				const prev = labelEl.textContent;
				labelEl.textContent = i18n.copied;
				setTimeout(() => {
					labelEl.textContent = prev;
					closeSharePopover();
				}, 1100);
			});
			return;
		}

		if (sharePopover && sharePopover.classList.contains('is-open') && !event.target.closest('#bep-share-popover')) {
			closeSharePopover();
		}

		if (event.target.closest('[data-bep-open-dl-modal]') && downloadModal) {
			event.preventDefault();
			downloadModal.classList.add('is-open');
			downloadModal.setAttribute('aria-hidden', 'false');
			document.body.style.overflow = 'hidden';
			return;
		}

		if (event.target.closest('[data-bep-dl-close]')) {
			closeDownloadModal();
			return;
		}

		if (event.target.closest('[data-bep-open-biblio]') && biblioModal) {
			event.preventDefault();
			biblioModal.classList.add('is-open');
			biblioModal.setAttribute('aria-hidden', 'false');
			document.body.style.overflow = 'hidden';
			return;
		}

		const exportBiblioBtn = event.target.closest('[data-bep-export-biblio]');
		if (exportBiblioBtn) {
			event.preventDefault();
			const wrap = exportBiblioBtn.closest('.bep-biblio-export-actions');
			if (!wrap) return;
			const format = exportBiblioBtn.dataset.bepExportBiblio;
			const pubTitle = wrap.dataset.biblioTitle || 'Publicacion';
			const pubSubtitle = wrap.dataset.biblioSubtitle || '';
			let items = [];
			try {
				items = JSON.parse(wrap.dataset.biblioJson || '[]');
			} catch {
				items = [];
			}
			const safeSlug = pubTitle.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 60) || 'ficha';
			const rowsHtml = items
				.map((it) => `<tr><th style="text-align:left;padding:7px 10px;border:1px solid #cbd5e1;background:#f8fafc;width:36%;">${escapeHtml(it.label)}</th><td style="padding:7px 10px;border:1px solid #cbd5e1;">${escapeHtml(it.value)}</td></tr>`)
				.join('');

			if (format === 'excel') {
				const xlsHtml = `\uFEFF<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="UTF-8"></head><body><h3>${escapeHtml(pubTitle)}</h3>${pubSubtitle ? `<p>${escapeHtml(pubSubtitle)}</p>` : ''}<table border="1"><thead><tr><th style="background:#4559b3;color:#ffffff;">Campo</th><th style="background:#4559b3;color:#ffffff;">Detalle</th></tr></thead><tbody>${rowsHtml}</tbody></table></body></html>`;
				const blob = new Blob([xlsHtml], { type: 'application/vnd.ms-excel;charset=utf-8;' });
				const url = URL.createObjectURL(blob);
				const a = document.createElement('a');
				a.href = url;
				a.download = `ficha-bibliografica-${safeSlug}.xls`;
				document.body.appendChild(a);
				a.click();
				a.remove();
				setTimeout(() => URL.revokeObjectURL(url), 1000);
			} else if (format === 'pdf') {
				const win = window.open('', '_blank', 'width=860,height=720');
				if (win) {
					win.document.write(`<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Ficha Bibliográfica — ${escapeHtml(pubTitle)}</title><style>body{font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:#1e293b;padding:32px;line-height:1.45;}h1{font-size:20px;margin:0 0 4px;color:#1e3a5f;}p.sub{margin:0 0 18px;color:#475569;font-size:14px;}h2{font-size:15px;margin:0 0 12px;text-transform:uppercase;letter-spacing:.04em;color:#4559b3;border-bottom:2px solid #4559b3;padding-bottom:6px;}table{width:100%;border-collapse:collapse;font-size:13px;}@media print{body{padding:10px;}}</style></head><body><h1>${escapeHtml(pubTitle)}</h1>${pubSubtitle ? `<p class="sub">${escapeHtml(pubSubtitle)}</p>` : ''}<h2>Ficha Bibliográfica</h2><table><tbody>${rowsHtml}</tbody></table></body></html>`);
					win.document.close();
					win.focus();
					setTimeout(() => win.print(), 250);
				}
			}
			return;
		}

		if (event.target.closest('[data-bep-biblio-close]')) {
			closeBiblioModal();
			return;
		}

		const lbTrigger = event.target.closest('[data-bep-lightbox]');
		if (lbTrigger && lightbox && lightboxImg) {
			event.preventDefault();
			lightboxImg.src = lbTrigger.dataset.bepLightbox || lbTrigger.getAttribute('src') || '';
			lightboxImg.alt = lbTrigger.getAttribute('alt') || '';
			lightbox.classList.add('is-open');
			lightbox.setAttribute('aria-hidden', 'false');
			document.body.style.overflow = 'hidden';
			return;
		}

		if (event.target.closest('[data-bep-lightbox-close]')) {
			closeLightbox();
			return;
		}

		const quickTrigger = event.target.closest('.bep-quickview-trigger');
		if (quickTrigger) {
			event.preventDefault();
			openQuickView(quickTrigger.dataset.postId, quickTrigger.dataset.focusPassword === '1');
			return;
		}

		if (event.target.closest('[data-bep-close]')) {
			closeModal();
			return;
		}

		const buyBtn = event.target.closest('.bep-track-buy');
		if (buyBtn && buyBtn.dataset.postId) {
			postAjax('bep_track_event', { post_id: buyBtn.dataset.postId, event: 'buy_click' }).catch(() => {});
			return;
		}

		const toggleCite = event.target.closest('.bep-toggle-cite');
		if (toggleCite) {
			const box = toggleCite.parentElement.querySelector('.bep-cite-box');
			if (box) {
				box.style.display = box.style.display === 'none' ? 'block' : 'none';
			}
			return;
		}

		const copyCite = event.target.closest('.bep-copy-cite');
		if (copyCite) {
			const text = copyCite.dataset.cite || '';
			navigator.clipboard?.writeText(text).then(() => {
				const prev = copyCite.textContent;
				copyCite.textContent = i18n.copied;
				setTimeout(() => {
					copyCite.textContent = prev;
				}, 2000);
			});
			return;
		}

		const shareTrackEl = event.target.closest('[data-bep-share-track]');
		if (shareTrackEl && shareTrackEl.dataset.bepShareTrack) {
			trackShare(shareTrackEl.dataset.bepShareTrack);
		}

		const copyLink = event.target.closest('.bep-copy-link');
		if (copyLink) {
			const url = copyLink.dataset.url || window.location.href;
			navigator.clipboard?.writeText(url).then(() => {
				const prev = copyLink.textContent;
				copyLink.textContent = i18n.copied;
				setTimeout(() => {
					copyLink.textContent = prev;
				}, 2000);
			});
		}
	});

	document.addEventListener('keydown', (event) => {
		if (event.key === 'Escape') {
			closeSharePopover();
			if (lightbox && lightbox.classList.contains('is-open')) {
				closeLightbox();
			} else if (downloadModal && downloadModal.classList.contains('is-open')) {
				closeDownloadModal();
			} else if (biblioModal && biblioModal.classList.contains('is-open')) {
				closeBiblioModal();
			} else if (modal && modal.classList.contains('is-open')) {
				closeModal();
			}
		}
	});

	/* ======================================================================
	   7. Inicialización al cargar el DOM
	   ====================================================================== */
	const initInfoTabs = () => {
		document.querySelectorAll('[data-bep-info-tabs]').forEach((wrap) => {
			const buttons = wrap.querySelectorAll('[data-info-tab]');
			const panels = wrap.querySelectorAll('[data-info-panel]');
			buttons.forEach((btn) => {
				btn.addEventListener('click', () => {
					const target = btn.dataset.infoTab;
					buttons.forEach((b) => {
						const active = b === btn;
						b.classList.toggle('is-active', active);
						b.setAttribute('aria-selected', active ? 'true' : 'false');
					});
					panels.forEach((p) => {
						p.classList.toggle('is-active', p.dataset.infoPanel === target);
					});
				});
			});
		});
	};

	document.addEventListener('DOMContentLoaded', () => {
		initCatalogs();
		initInfoTabs();
		document.querySelectorAll('[data-bep-audio-player]').forEach(initAudioPlayer);
		document.querySelectorAll('[data-bep-gallery-reader]').forEach(initGalleryReader);
		document.querySelectorAll('[data-bep-pdfjs]').forEach(initPdfJsReader);
		bindPasswordForms(document);

		const singleWrap = document.querySelector('[data-bep-single-id]');
		if (singleWrap && singleWrap.dataset.bepSingleId) {
			postAjax('bep_track_event', {
				post_id: singleWrap.dataset.bepSingleId,
				event: 'view',
			}).catch(() => {});
		}
	});
})();
