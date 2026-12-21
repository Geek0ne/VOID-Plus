/* eslint-disable no-unused-vars */
/* eslint-disable linebreak-style */
/* eslint-disable no-undef */
/* eslint-disable no-console */
// VOID-Plus
// Author: Geek0ne
// Link: https://github.com/Geek0ne/VOID-Plus

console.log(' %c Theme VOID-Plus %c https://github.com/Geek0ne/VOID-Plus ', 'color: #fadfa3; background: #23b7e5; padding:5px;', 'background: #1c2b36; padding:5px;');

var VOIDPlus_Content = {
    countWords: function () {
        if ($('#totalWordCount').length) {
            var total = 0;
            $.each($('a.archive-title'), function (i, item) {
                total += parseInt($(item).attr('data-words'));
            });
            $('#totalWordCount').html(total);
        }
    },

    // 解析文章目录
    parseTOC: function () {
        if ($('.TOC').length > 0) {
            // 为缺少锚点的标题生成 id
            // tocbot 的目录链接与高亮定位都依赖标题 id，缺失时链接会退化为 "#"
            // 导致：点击不跳转、高亮永远停在第一项
            $('div.articleBody').find('h2, h3, h4, h5').each(function (index) {
                if (!this.id) {
                    this.id = 'toc-heading-' + index;
                }
            });
            var toc_option = {
                // Where to render the table of contents.
                tocSelector: '.TOC',
                // Where to grab the headings to build the table of contents.
                contentSelector: 'div.articleBody',
                // Which headings to grab inside of the contentSelector element.
                headingSelector: 'h2, h3, h4, h5',
                // 收缩深度
                collapseDepth: 6,
                // 固定顶栏高度，修正高亮判定与跳转落点
                headingsOffset: 60
            };
            tocbot.init(toc_option);
            $.each($('.toc-link'), function(i, item){
                $(item).click(function(){
                    VOIDPlus_SmoothScroller.scrollTo($(this).attr('href'), -60);
                    if(window.innerWidth < 1200) {
                        TOC.close();
                    }
                    return false;
                });
            });
            VOIDPlus_TOC.init();
            // 检查目录
            if(window.innerWidth >= 1200) {
                TOC.open();
            } 
        }
    },

    // 解析照片集
    parsePhotos: function () {
        $.each($('div.articleBody figure:not(.size-parsed)'), function (i, item){
            var img = new Image();
            img.onload = function () {
                var w = parseFloat(img.width);
                var h = parseFloat(img.height);
                $(item).addClass('size-parsed');
                $(item).css('width', w + 'px');
                $(item).css('flex-grow', w * 50 / h);
                $(item).find('a').css('padding-top', h / w * 100 + '%');
            };
            img.src = $(item).find('img').attr('data-src');
        });
    },

    // 处理友链列表
    parseBoardThumbs: function () {
        $.each($('.board-thumb'), function(i, item) {
            if (VOIDPlusConfig.lazyload) {
                if (VOIDPlusConfig.browserLevelLoadingLazy) {
                    $(item).html('<img class="lazyload browserlevel-lazy" src="' +$(item).attr('data-thumb')+ '" loading="lazy">');
                } else {
                    $(item).html('<img class="lazyload" data-src="' +$(item).attr('data-thumb')+ '">');
                }
            } else {
                $(item).html('<img src="' +$(item).attr('data-thumb')+ '">');
            }
        });
    },

    // 解析URL
    parseUrl: function () {
        var domain = document.domain;
        $('a:not(a[href^="#"]):not(".post-like")').each(function (i, item) {
            if ((!$(item).attr('target') || (!$(item).attr('target') == '' && !$(item).attr('target') == '_self'))) {
                if (item.hostname != domain) {
                    $(item).attr('target', '_blank');
                }
            }
        });

        if (VOIDPlusConfig.PJAX) {
            $.each($('a:not(a[target="_blank"], a[no-pjax])'), function (i, item) {
                if (item.hostname == domain) {
                    $(item).addClass('pjax');
                }
            });
            $(document).pjax('a.pjax', {
                container: '#pjax-container',
                fragment: '#pjax-container',
                timeout: 8000
            });
        }
    },

    highlight: function () {
        $.each($('.yue pre code'), function (i, item) {
            var classStr = $(item).attr('class');

            if (typeof(classStr) == 'undefined') {
                classStr = 'language-none';
            }

            if (classStr.indexOf('lang') == -1) {
                classStr += ' language-none';
            }

            // 语言类名归一化：小写 + 常见围栏映射
            // K8s/Helm/Compose 配置本质是 YAML，不单独设语言；golang/rust 别名同理
            var langAlias = {
                'k8s': 'yaml', 'kubernetes': 'yaml', 'helm': 'yaml', 'compose': 'yaml', 'docker-compose': 'yaml',
                'conf': 'ini', 'config': 'ini',
                'golang': 'go', 'rs': 'rust', 'py3': 'python', 'shell-session': 'bash', 'console': 'bash'
            };
            classStr = classStr.replace(/(\blang(?:uage)?-)([\w#+-]+)/g, function (m, p, w) {
                w = w.toLowerCase();
                return p + (langAlias[w] || w);
            });

            $(item).attr('class', classStr);
        });
        
        Prism.highlightAll();
        VOIDPlus_Content.codeToolbar();
    },

    codeToolbar: function () {
        // 为代码块添加右上角语言标签 + 一键复制按钮
        $('.yue pre').each(function (i, pre) {
            if ($(pre).find('.code-toolbar').length) return;
            var code = pre.querySelector('code');
            var cls = (code && code.className) || '';
            var m = cls.match(/(?:^|\s)(?:lang|language)-([\w#+-]+)/);
            var lang = m ? m[1].toUpperCase() : 'TEXT';

            var bar = document.createElement('div');
            bar.className = 'code-toolbar';

            var label = document.createElement('span');
            label.className = 'code-lang';
            label.textContent = lang;

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'code-copy';
            btn.setAttribute('aria-label', '复制代码');
            btn.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg><span>复制</span>';
            btn.addEventListener('click', function () {
                var text = code ? (code.textContent || '') : (pre.textContent || '');
                var done = function () {
                    btn.classList.add('copied');
                    btn.querySelector('span').textContent = '已复制';
                    setTimeout(function () {
                        btn.classList.remove('copied');
                        btn.querySelector('span').textContent = '复制';
                    }, 1600);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(done, function () {
                        VOIDPlus_Content.copyFallback(text);
                        done();
                    });
                } else {
                    VOIDPlus_Content.copyFallback(text);
                    done();
                }
            });

            bar.appendChild(label);
            bar.appendChild(btn);
            pre.insertBefore(bar, pre.firstChild);
        });
    },

    copyFallback: function (text) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(ta);
    },

    bigfoot: function () {
        // 初始化注脚
        $.bigfoot({ actionOriginalFN: 'ignore' });
    },

    pangu: function () {
        pangu.spacingElementByTagName('p');
    },

    math: function () {
        if (VOIDPlusConfig.enableMath && typeof MathJax !== 'undefined') {
            MathJax.Hub.Config({
                tex2jax: {inlineMath: [['$','$'], ['\\(','\\)']]}
            });
            MathJax.Hub.Queue(['Typeset', MathJax.Hub]);
        }
    },

    hyphenate: function() {
        $('div.articleBody p, div.articleBody blockquote').hyphenate('en-us');
    }
};

// 目录：当前章节高亮跟随滚动，章节标题旁可一键复制锚点链接。
// tocbot 自带的滚动定位依赖标题的 offsetTop，祖先元素一旦有定位就会算偏，
// 这里改用视口坐标自己算，结果更稳，也便于统一高亮样式。
var VOIDPlus_TOC = {
    headings: [],
    links: [],
    activeIndex: -1,
    ticking: false,
    bound: false,

    init: function () {
        var self = this;
        this.headings = [];
        this.links = [];
        $('div.articleBody').find('h2, h3, h4, h5').each(function () {
            self.headings.push(this);
        });
        $('.TOC .toc-link').each(function () {
            self.links.push(this);
        });
        this.activeIndex = -1;
        if (!this.headings.length) {
            return;
        }
        this.addAnchorButtons();
        if (!this.bound) {
            this.bound = true;
            window.addEventListener('scroll', function () {
                self.request();
            }, { passive: true });
            window.addEventListener('resize', function () {
                self.request();
            });
        }
        this.update();
    },

    // 标题右侧加「复制链接」按钮
    addAnchorButtons: function () {
        var self = this;
        $.each(this.headings, function (i, heading) {
            if (!heading.id || $(heading).find('.void-anchor-btn').length > 0) {
                return;
            }
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'void-anchor-btn';
            btn.setAttribute('aria-label', '复制本节链接');
            btn.title = '复制本节链接';
            btn.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>';
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                self.copyLink(heading, btn);
            });
            heading.appendChild(btn);
        });
    },

    copyLink: function (heading, btn) {
        var url = window.location.origin + window.location.pathname + '#' + heading.id;
        var done = function () {
            btn.classList.add('copied');
            setTimeout(function () {
                btn.classList.remove('copied');
            }, 1600);
            VOIDPlus.alert('本节链接已复制');
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(done, function () {
                VOIDPlus_Content.copyFallback(url);
                done();
            });
        } else {
            VOIDPlus_Content.copyFallback(url);
            done();
        }
    },

    request: function () {
        if (this.ticking) {
            return;
        }
        this.ticking = true;
        var self = this;
        window.requestAnimationFrame(function () {
            self.ticking = false;
            self.update();
        });
    },

    update: function () {
        if (!this.headings.length) {
            return;
        }
        // 视口内露出这个高度以内算作「当前章节」
        var offset = 100;
        var index = 0;
        for (var i = 0; i < this.headings.length; i++) {
            if (this.headings[i].getBoundingClientRect().top - offset <= 0) {
                index = i;
            } else {
                break;
            }
        }
        var doc = document.documentElement;
        if ((window.pageYOffset || doc.scrollTop) + window.innerHeight >= doc.scrollHeight - 4) {
            index = this.headings.length - 1;
        }
        this.setActive(index);
    },

    setActive: function (index) {
        if (index === this.activeIndex) {
            return;
        }
        this.activeIndex = index;
        var link = this.links[index];
        if (!link) {
            return;
        }
        $.each(this.links, function (i, item) {
            $(item).removeClass('is-active');
        });
        $(link).addClass('is-active');
        this.revealLink(link);
    },

    // 高亮项滚出目录可视区时把它带回视野
    revealLink: function (link) {
        var toc = document.querySelector('.TOC');
        if (!toc || toc.scrollHeight <= toc.clientHeight + 4) {
            return;
        }
        var lr = link.getBoundingClientRect();
        var tr = toc.getBoundingClientRect();
        if (lr.top < tr.top) {
            toc.scrollTop -= (tr.top - lr.top) + 8;
        } else if (lr.bottom > tr.bottom) {
            toc.scrollTop += (lr.bottom - tr.bottom) + 8;
        }
    }
};

// 专注阅读模式：目录让位、正文收窄居中并放大，状态记在浏览器本地。
var VOIDPlus_Focus = {
    KEY: 'voidplus_focus_mode',
    enabled: false,
    inited: false,

    init: function () {
        var self = this;
        if (!this.inited) {
            this.inited = true;
            $(document).on('keydown', function (e) {
                if (e.keyCode === 27 && self.enabled) {
                    self.toggle();
                }
            });
        }
        this.sync();
    },

    // 按本地记录决定是否进入专注模式，只在文章页生效
    sync: function () {
        var want = false;
        if ($('#void-reading-progress').length > 0) {
            try {
                want = (window.localStorage.getItem(this.KEY) === '1');
            } catch (e) {
                want = false;
            }
        }
        this.apply(want, true);
    },

    apply: function (on, keepRecord) {
        this.enabled = !!on;
        if (on) {
            document.documentElement.classList.add('void-focus-mode');
        } else {
            document.documentElement.classList.remove('void-focus-mode');
        }
        var btn = document.getElementById('toggle-focus');
        if (btn) {
            btn.classList.toggle('active', this.enabled);
            var link = btn.querySelector('a');
            if (link) {
                link.setAttribute('aria-label', this.enabled ? '退出专注阅读模式' : '进入专注阅读模式');
            }
        }
        if (!keepRecord) {
            try {
                window.localStorage.setItem(this.KEY, this.enabled ? '1' : '0');
            } catch (e) {}
        }
    },

    toggle: function () {
        this.apply(!this.enabled, false);
    }
};

// 阅读进度条：文章顶部一条渐变色线条，随滚动更新宽度。
// 元素放在 PJAX 容器内，PJAX 切换页面时会随之增删；
// 因此这里每次都按 id 重新取元素，不用缓存引用。
var VOIDPlus_ReadingProgress = {
    ticking: false,
    init: function () {
        var self = this;
        window.addEventListener('scroll', function () {
            self.request();
        }, { passive: true });
        window.addEventListener('resize', function () {
            self.request();
        });
        this.update();
    },
    request: function () {
        if (this.ticking) {
            return;
        }
        this.ticking = true;
        var self = this;
        window.requestAnimationFrame(function () {
            self.ticking = false;
            self.update();
        });
    },
    update: function () {
        var bar = document.getElementById('void-reading-progress');
        if (!bar) {
            return;
        }
        var doc = document.documentElement;
        var body = document.body;
        var scrollTop = window.pageYOffset || doc.scrollTop || body.scrollTop || 0;
        var total = Math.max(doc.scrollHeight, body.scrollHeight) - window.innerHeight;
        var percent = total > 0 ? (scrollTop / total) * 100 : 0;
        bar.style.width = Math.min(100, Math.max(0, percent)) + '%';
    }
};

var VOIDPlus = {
    // 初始化单页应用
    init: function () {
        /* 初始化 UI */
        VOIDPlus_Ui.checkHeader();
        VOIDPlus_Ui.MasonryCtrler.init();
        VOIDPlus_Ui.DarkModeSwitcher.checkColorScheme();
        VOIDPlus_Ui.checkScrollTop();
        VOIDPlus_Content.parseBoardThumbs();
        VOIDPlus_Ui.lazyload();
        VOIDPlus_Ui.headroom();

        VOIDPlus_ReadingProgress.init();
        VOIDPlus_Focus.init();

        VOIDPlus_Content.countWords();
        VOIDPlus_Content.parseTOC();
        VOIDPlus_Content.parsePhotos();
        VOIDPlus_Content.highlight();
        VOIDPlus_Content.parseUrl();
        VOIDPlus_Content.pangu();
        VOIDPlus_Content.bigfoot();
        VOIDPlus_Content.math();
        VOIDPlus_Content.hyphenate();
        
        VOIDPlus_Vote.reload();
        AjaxComment.init();

        $('body').on('click', function (e) {
            if (!VOIDPlus_Util.clickIn(e, '.mobile-search-form') && !VOIDPlus_Util.clickIn(e, '#toggle-mobile-search')) {
                if ($('.mobile-search-form').hasClass('opened')) {
                    $('.mobile-search-form').removeClass('opened');
                    return false;
                }
            }
            if (!VOIDPlus_Util.clickIn(e, '#toggle-setting-pc') && !VOIDPlus_Util.clickIn(e, '#toggle-setting')) {
                if ($('body').hasClass('setting-panel-show') && !VOIDPlus_Util.clickIn(e, '#setting-panel')) {
                    $('body').removeClass('setting-panel-show');
                    setTimeout(function () {
                        $('#setting-panel').hide();
                    }, 300);
                    return false;
                }
            }
        });
    },

    // PJAX 开始前
    beforePjax: function () {
        NProgress.start();
        VOIDPlus_Ui.reset();
    },

    // PJAX 结束后
    afterPjax: function () {
        NProgress.done();

        VOIDPlus_Content.parseBoardThumbs();

        if ($('#loggin-form').length) {
            $('#loggin-form').addClass('need-refresh');
        }

        VOIDPlus_Ui.MasonryCtrler.init();
        VOIDPlus_Ui.lazyload();
        
        VOIDPlus_Ui.checkScrollTop();
        VOIDPlus_ReadingProgress.update();
        VOIDPlus_Focus.sync();
        VOIDPlus_Content.countWords();
        VOIDPlus_Content.parseTOC();
        VOIDPlus_Content.parsePhotos();
        VOIDPlus_Content.parseUrl();
        VOIDPlus_Content.highlight();
        VOIDPlus_Content.math();
        VOIDPlus_Content.hyphenate();
        VOIDPlus_Content.pangu();
        VOIDPlus_Content.bigfoot();

        VOIDPlus_Vote.reload();

        // 重载表情
        if ($('.OwO').length > 0) {
            new OwO({
                logo: 'OωO',
                container: document.getElementsByClassName('OwO')[0],
                target: document.getElementsByClassName('input-area')[0],
                api: '/usr/themes/VOID-Plus/assets/libs/owo/OwO_03.json',
                position: 'down',
                width: '400px',
                maxHeight: '250px'
            });
        }
        
        AjaxComment.init();
    },

    endPjax: function () {
        if ($('.TOC').length < 1) {	
            TOC.close();
        }
    },

    alert: function (content, time) {
        var errTemplate = '<div class="msg" id="msg{id}">{Text}</div>';
        var id = new Date().getTime();
        $('body').prepend(errTemplate.replace('{Text}', content).replace('{id}', id));
        $.each($('.msg'), function (i, item) {
            if ($(item).attr('id') != 'msg' + id) {
                $(item).css('top', $(item).offset().top - $(document).scrollTop() + $('.msg#msg' + id).outerHeight() + 20 + 'px');
            }
        });
        $('.msg#msg' + id).addClass('show');
        var t = time;
        if (typeof (t) != 'number') {
            t = 2500;
        }
        setTimeout(function () {
            $('.msg#msg' + id).addClass('hide');
            setTimeout(function () {
                $('.msg#msg' + id).remove();
            }, 1000);
        }, t);
    },

    startSearch: function (item) {
        var c = $(item).val();
        $(item).val('');
        $(item).blur();
        if (!c || c == '') {
            $(item).attr('placeholder', '你还没有输入任何信息');
            return;
        }
        var t = VOIDPlusConfig.searchBase + c;
        if (VOIDPlusConfig.PJAX) {
            $.pjax({
                url: t,
                container: '#pjax-container',
                fragment: '#pjax-container',
                timeout: 8000,
            });
        } else {
            window.open(t, '_self');
        }
    },
    
    enterSearch: function (item) {
        var event = window.event || arguments.callee.caller.arguments[0];
        if (event.keyCode == 13) {
            VOIDPlus.startSearch(item);
        }
    }
};

var VOIDPlus_Vote = {
    // 点赞粒子特效：每次点击都在点击处炸开一圈粒子，只对文章点赞按钮生效
    burst: function (item) {
        if (!item || !item.classList || !item.classList.contains('post-like')) {
            return;
        }
        var rect = item.getBoundingClientRect();
        var evt = window.event;
        var x = (evt && evt.clientX) ? evt.clientX : rect.left + rect.width / 2;
        var y = (evt && evt.clientY) ? evt.clientY : rect.top + rect.height / 2;

        var wrap = document.createElement('div');
        wrap.className = 'void-vote-burst';
        wrap.style.left = x + 'px';
        wrap.style.top = y + 'px';

        var colors = ['#2f9e44', '#43a857', '#8ff0ab', '#ffe150'];
        var count = 28;
        for (var i = 0; i < count; i++) {
            var p = document.createElement('span');
            var angle = (Math.PI * 2 * i) / count + (Math.random() - 0.5) * 0.4;
            var dist = 50 + Math.random() * 65;
            p.style.setProperty('--tx', (Math.cos(angle) * dist).toFixed(1) + 'px');
            p.style.setProperty('--ty', (Math.sin(angle) * dist).toFixed(1) + 'px');
            p.style.backgroundColor = colors[i % colors.length];
            p.style.animationDelay = (Math.random() * 0.08).toFixed(3) + 's';
            wrap.appendChild(p);
        }
        document.body.appendChild(wrap);
        window.setTimeout(function () {
            if (wrap.parentNode) {
                wrap.parentNode.removeChild(wrap);
            }
        }, 1100);
    },

    vote: function (item) {
        VOIDPlus_Vote.burst(item);
        var type = $(item).attr('data-type');
        var id = $(item).attr('data-item-id');
        var table = $(item).attr('data-table');

        var cookieName = 'voidplus_vote_' + table + '_' + type;
        var voted = VOIDPlus_Util.getCookie(cookieName);
        if (voted == null) voted = ',';

        // 首先检查本地 cookie
        if (voted.indexOf(',' + id + ',') != -1) {
            $(item).addClass('done');
            VOIDPlus.alert('您已经投过票了~');
            return;
        }

        // 当是评论投票时检查是否已经投过另一个选项
        if ($(item).hasClass('comment-vote')) {
            var type_2 = '';
            if (type == 'up') type_2 = 'down';
            else type_2 = 'up';
            if (VOIDPlus_Vote.checkVoted(type_2, id, table)) {
                VOIDPlus.alert('暂不支持更改投票哦～');
                return;
            }
        }

        $.ajax({
            // 动作名必须带值：Typecho 1.3 的 Request::is() 不认空值查询键
            url: VOIDPlusConfig.votePath + table + '=1',
            type: 'POST',
            data: JSON.stringify({
                'id': parseInt(id),
                'type': type
            }),
            contentType: 'application/json; charset=utf-8',
            dataType: 'json',
            success: function (data) {
                if (data.code >= 200 && data.code < 400) {
                    $(item).addClass('done');
                    voted += id + ',';
                    VOIDPlus_Util.setCookie(cookieName, voted, 3600 * 24 * 90);
                }
                switch (data.code) {
                case 200:
                    var prev = parseInt($(item).find('.value').text());
                    $(item).find('.value').text(prev + 1);
                    break;
                case 302:
                    VOIDPlus.alert('您好像已经投过票了呢～');
                    break;
                case 403:
                    VOIDPlus.alert('暂不支持更改投票哦～');
                    break;
                default:
                    break;
                }
            },
            error: function () {
                VOIDPlus.alert('投票失败 o(╥﹏╥)o，请稍后重试');
            }
        });
    },

    checkVoted: function (type, id, table) {
        var cookieName = 'voidplus_vote_' + table + '_' + type;
        var voted = VOIDPlus_Util.getCookie(cookieName);
        if (voted == null) voted = ',';
        return voted.indexOf(',' + id + ',') != -1;
    },

    reload: function () {
        // 高亮已记录的
        $.each($('.vote-button'), function (i, item) {
            var type = $(item).attr('data-type');
            var id = $(item).attr('data-item-id');
            var table = $(item).attr('data-table');

            if (VOIDPlus_Vote.checkVoted(type, id, table)) {
                $(item).addClass('done');
            }
        });
    },

    toggleFoldComment: function (coid, item) {
        var sel = '#comment-'+String(coid);
        $(sel).toggleClass('fold');
        if ($(sel).hasClass('fold')) {
            $(item).text('点击展开');
        } else {
            $(item).text('还是叠上吧');
        }
    },
};

var Share = {
    parseItem: function (item) {
        item = $(item).parent();
        return {
            url: $(item).attr('data-url'),
            title: $(item).attr('data-title'),
            excerpt: $(item).attr('data-excerpt'),
            img: $(item).attr('data-img'),
            twitter: $(item).attr('data-twitter'),
            weibo: $(item).attr('data-weibo'),
        };
    },

    toWeibo: function (item) {
        var content = Share.parseItem(item);
        var url = 'http://service.weibo.com/share/share.php?appkey=&title=分享《'+ content.title + '》 @' + content.weibo + '%0a%0a' + content.excerpt
            +'&url='+content.url
            +'&pic='+content.img+'&searchPic=false&style=simple';
        window.open(url);
    },

    toTwitter: function (item) {
        var content = Share.parseItem(item);
        var url = 'https://twitter.com/intent/tweet?text=分享《'+ content.title + '》 @' + content.twitter + '%0a%0a' + content.excerpt
            + '%20' + content.url;
        window.open(url);
    },

    // 统一的浮层提示。传入锚点元素时贴在按钮上方，避免用户在页面底部点击
    // 却看不到出现在页面顶部的提示
    notify: function (message, anchor) {
        var tip = document.getElementById('void-share-tip');
        if (!tip) {
            tip = document.createElement('div');
            tip.id = 'void-share-tip';
            tip.setAttribute('role', 'status');
            tip.style.cssText = [
                'position:fixed',
                'left:50%',
                'top:36px',
                'transform:translate(-50%,-12px)',
                'z-index:99999',
                'max-width:80vw',
                'padding:10px 20px',
                'border-radius:8px',
                'font-size:14px',
                'line-height:1.5',
                'text-align:center',
                'color:#fff',
                'background:rgba(0,0,0,.82)',
                'box-shadow:0 6px 24px rgba(0,0,0,.24)',
                'opacity:0',
                'pointer-events:none',
                'transition:opacity .2s ease,transform .2s ease'
            ].join(';');
            document.body.appendChild(tip);
        }
        tip.textContent = message;

        var top = 36;
        var left = '50%';
        var hidden = 'translate(-50%,-12px)';
        if (anchor && anchor.getBoundingClientRect) {
            var rect = anchor.getBoundingClientRect();
            if (rect.width && rect.top) {
                top = Math.max(12, rect.top - 58);
                left = Math.round(rect.left + rect.width / 2) + 'px';
                hidden = 'translate(-50%,6px)';
            }
        }
        var margin = 16;
        var maxLeft = Math.max(margin, (window.innerWidth || 800) - margin);
        var leftPx = parseInt(left, 10);
        if (!isNaN(leftPx) && leftPx > maxLeft) {
            left = maxLeft + 'px';
        }
        if (!isNaN(leftPx) && leftPx < margin) {
            left = margin + 'px';
        }
        tip.style.left = left;
        tip.style.top = top + 'px';

        requestAnimationFrame(function () {
            tip.style.opacity = '1';
            tip.style.transform = 'translate(-50%,0)';
        });
        clearTimeout(Share.tipTimer);
        Share.tipTimer = setTimeout(function () {
            tip.style.opacity = '0';
            tip.style.transform = hidden;
        }, 2400);
    },

    copyLink: function (text, message, anchor) {
        var done = function () {
            Share.notify(message, anchor);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done, function () {
                VOIDPlus_Content.copyFallback(text);
                done();
            });
        } else {
            VOIDPlus_Content.copyFallback(text);
            done();
        }
    },

    // 优先调起系统分享面板（移动端可直接在面板里选微信、QQ、Instagram，
    // 标题与链接一并带过去）；浏览器不支持或用户取消时，走平台专属方案
    withNativeShare: function (item, fallback) {
        var content = Share.parseItem(item);
        if (navigator.share) {
            try {
                navigator.share({
                    title: content.title,
                    text: content.excerpt || content.title,
                    url: content.url
                }).then(function () {}, function () {
                    fallback(content, item);
                });
                return;
            } catch (e) {
                // 非用户手势等情况下会抛错，继续走平台专属方案
            }
        }
        fallback(content, item);
    },

    open: function (url) {
        window.open(url, '_blank', 'noopener');
    },

    // 二维码浮层：微信等无网页分享接口的平台用它让用户扫码分享
    showQrCode: function (url, title, tip) {
        Share.loadQrCode(function () {
            Share.renderQrCode(url, title, tip);
        });
    },

    // 二维码库独立存放，按需加载，不进主包
    loadQrCode: function (done) {
        if (typeof qrcode === 'function') {
            done();
            return;
        }
        var script = document.getElementById('void-qrcode-script');
        if (script) {
            script.onload = done;
            script.onerror = done;
            return;
        }
        var src = (window.VOIDPlusConfig && VOIDPlusConfig.qrcodeUrl) || '';
        if (!src) {
            done();
            return;
        }
        script = document.createElement('script');
        script.id = 'void-qrcode-script';
        script.src = src;
        script.onload = done;
        script.onerror = done;
        document.head.appendChild(script);
    },

    renderQrCode: function (url, title, tip) {
        var layer = document.getElementById('void-share-qrcode');
        if (!layer) {
            layer = document.createElement('div');
            layer.id = 'void-share-qrcode';
            layer.style.cssText = [
                'position:fixed',
                'top:0', 'right:0', 'bottom:0', 'left:0',
                'z-index:99998',
                'display:flex',
                'align-items:center',
                'justify-content:center',
                'padding:20px',
                'background:rgba(0,0,0,.55)',
                'opacity:0',
                'transition:opacity .2s ease'
            ].join(';');
            layer.innerHTML = '<div class="void-share-qrcode-card">'
                + '<div class="void-share-qrcode-tip"></div>'
                + '<div class="void-share-qrcode-body"></div>'
                + '<div class="void-share-qrcode-title"></div>'
                + '<div class="void-share-qrcode-url"></div>'
                + '<button type="button" class="void-share-qrcode-close">关闭</button>'
                + '</div>';
            document.body.appendChild(layer);
            layer.addEventListener('click', function (e) {
                if (e.target === layer || e.target.className === 'void-share-qrcode-close') {
                    Share.hideQrCode();
                }
            });
        }

        var card = layer.firstChild;
        card.style.cssText = [
            'width:100%', 'max-width:300px',
            'padding:22px 20px 18px',
            'border-radius:14px',
            'background:#fff',
            'color:#333',
            'text-align:center',
            'box-shadow:0 20px 60px rgba(0,0,0,.35)',
            'font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,'
                + 'PingFang SC,Hiragino Sans GB,Microsoft Yahei,sans-serif'
        ].join(';');

        var tipEl = layer.querySelector('.void-share-qrcode-tip');
        tipEl.style.cssText = 'font-size:15px;font-weight:600;margin-bottom:14px;';
        tipEl.textContent = tip || '扫码分享';

        var body = layer.querySelector('.void-share-qrcode-body');
        body.style.cssText = 'width:200px;height:200px;margin:0 auto;';
        body.innerHTML = '';

        var titleEl = layer.querySelector('.void-share-qrcode-title');
        titleEl.style.cssText = 'font-size:13px;margin-top:12px;color:#555;'
            + 'word-break:break-all;line-height:1.5;';
        titleEl.textContent = title || '';

        var urlEl = layer.querySelector('.void-share-qrcode-url');
        urlEl.style.cssText = 'font-size:11px;margin-top:4px;color:#999;'
            + 'word-break:break-all;line-height:1.4;';
        urlEl.textContent = url;

        var closeBtn = layer.querySelector('.void-share-qrcode-close');
        closeBtn.style.cssText = 'margin-top:14px;padding:7px 22px;border:none;'
            + 'border-radius:8px;cursor:pointer;font-size:14px;'
            + 'color:#fff;background:#bd6262;';

        // 生成二维码（0 表示自动选择可容纳的最小版本）
        if (typeof qrcode === 'function') {
            var code = null;
            for (var t = 0; t <= 40; t++) {
                try {
                    var q = qrcode(t, 'M');
                    q.addData(url);
                    q.make();
                    code = q;
                    break;
                } catch (e) {
                    // 容量不足，换更大的版本号
                }
            }
            if (code) {
                body.innerHTML = code.createSvgTag({cellSize: 4, margin: 2, scalable: true});
                var svg = body.firstChild;
                svg.setAttribute('width', '200');
                svg.setAttribute('height', '200');
                svg.style.width = '200px';
                svg.style.height = '200px';
            }
        }
        if (!body.innerHTML) {
            body.style.cssText = 'width:auto;height:auto;color:#999;font-size:13px;'
                + 'line-height:1.6;';
            body.textContent = '二维码生成失败，请复制链接分享';
        }

        layer.style.opacity = '1';
        layer.style.pointerEvents = 'auto';
        Share.qrcodeEsc = function (e) {
            if (e.keyCode === 27) {
                Share.hideQrCode();
            }
        };
        document.addEventListener('keydown', Share.qrcodeEsc);
    },

    hideQrCode: function () {
        var layer = document.getElementById('void-share-qrcode');
        if (layer) {
            layer.style.opacity = '0';
            // 遮罩只是变透明了，元素仍铺满全屏且 z-index 极高，
            // 会继续拦截整页点击，必须同时退出命中测试
            layer.style.pointerEvents = 'none';
        }
        if (Share.qrcodeEsc) {
            document.removeEventListener('keydown', Share.qrcodeEsc);
            Share.qrcodeEsc = null;
        }
    },

    toFacebook: function (item) {
        var content = Share.parseItem(item);
        Share.open('https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(content.url)
            + '&quote=' + encodeURIComponent('分享《' + content.title + '》'));
    },

    // Instagram 没有网页分享接口：系统分享面板里可选中 Instagram，
    // 否则唤起 Instagram App 并复制标题与链接
    toInstagram: function (item) {
        Share.withNativeShare(item, function (content, anchor) {
            Share.openInstagram(content, anchor);
        });
    },

    openInstagram: function (content, anchor) {
        try {
            window.location.href = 'instagram://';
        } catch (e) {
            // 浏览器可能拦截自定义协议，忽略即可
        }
        Share.copyLink(content.title + '\n' + content.url,
            '标题与链接已复制，打开 Instagram 粘贴分享', anchor);
    },

    // 微信没有网页分享接口：系统分享面板里可选中微信，
    // 否则弹出二维码，用微信扫一扫即可分享链接与标题
    toWechat: function (item) {
        Share.withNativeShare(item, function (content) {
            Share.showQrCode(content.url, content.title, '微信扫一扫，分享这篇文章');
        });
    },

    // 腾讯官方分享页：可分享到 QQ 好友、群组与 QQ 空间，页面自带二维码
    toQQ: function (item) {
        Share.withNativeShare(item, function (content) {
            Share.open('https://connect.qq.com/widget/shareqq/iframe_index.html?url='
                + encodeURIComponent(content.url)
                + '&title=' + encodeURIComponent(content.title)
                + '&desc=' + encodeURIComponent(content.excerpt || content.title)
                + '&site=' + encodeURIComponent(content.title));
        });
    },

    toTelegram: function (item) {
        var content = Share.parseItem(item);
        Share.open('https://t.me/share/url?url=' + encodeURIComponent(content.url)
            + '&text=' + encodeURIComponent('分享《' + content.title + '》'));
    },

    toLinkedIn: function (item) {
        var content = Share.parseItem(item);
        Share.open('https://www.linkedin.com/sharing/share-offsite/?url=' + encodeURIComponent(content.url));
    }
};

var AjaxComment = {
    noName: '必须填写用户名',
    noMail: '必须填写电子邮箱地址',
    noUrl: '必须填写 URL',
    noContent: '必须填写评论内容',
    invalidMail: '邮箱地址不合法',
    commentsOrder: 'DESC',
    commentList: '.comment-list',
    comments: '#comments .comments-title',
    commentReply: '.comment-reply',
    commentForm: '#comment-form',
    respond: '.respond',
    textarea: '#textarea',
    submitBtn: '#comment-submit-button',
    newID: '',
    parentID: '',

    bindClick: function () {
        $(AjaxComment.commentReply + ' a, #cancel-comment-reply-link').unbind('click');
        $(AjaxComment.commentReply + ' a').click(function () { // 回复
            AjaxComment.parentID = $(this).parent().parent().parent().attr('id');
            $(AjaxComment.textarea).focus();
        });
        $('#cancel-comment-reply-link').click(function () { // 取消
            AjaxComment.parentID = '';
        });
    },

    err: function () {
        $(AjaxComment.submitBtn).attr('disabled', false);
        AjaxComment.newID = '';
    },

    finish: function () {
        TypechoComment.cancelReply();
        $(AjaxComment.submitBtn).html('提交评论');
        $(AjaxComment.textarea).val('');
        $(AjaxComment.submitBtn).attr('disabled', false);
        if ($('#comment-' + AjaxComment.newID).length > 0) {
            VOIDPlus_SmoothScroller.scrollTo($('#comment-' + AjaxComment.newID).offset().top, -60);
            $('#comment-' + AjaxComment.newID).fadeTo(500, 1);
        }
        $('.comment-num .num').html(parseInt($('.comment-num .num').html()) + 1);
        AjaxComment.bindClick();
        VOIDPlus_Content.highlight();
    },

    init: function () {
        AjaxComment.bindClick();
        $(AjaxComment.commentForm).submit(function () { // 提交事件
            $(AjaxComment.submitBtn).attr('disabled', true);

            /* 检查 */
            if ($(AjaxComment.commentForm).find('#author')[0]) {
                if ($(AjaxComment.commentForm).find('#author').val() == '') {
                    VOIDPlus.alert(AjaxComment.noName);
                    AjaxComment.err();
                    return false;
                }

                if (typeof $(AjaxComment.commentForm).find('#mail').attr('required') != 'undefined') {
                    // 需要邮箱
                    if ($(AjaxComment.commentForm).find('#mail').val() == '') {
                        VOIDPlus.alert(AjaxComment.noMail);
                        AjaxComment.err();
                        return false;
                    }
                }

                if ($(AjaxComment.commentForm).find('#mail').val() != '') {
                    var filter = /^[^@\s<&>]+@([a-z0-9]+\.)+[a-z]{2,4}$/i;
                    if (!filter.test($(AjaxComment.commentForm).find('#mail').val())) {
                        VOIDPlus.alert(AjaxComment.invalidMail);
                        AjaxComment.err();
                        return false;
                    }
                }

                if ($(AjaxComment.commentForm).find('#url').val() == '' 
                    && typeof $(AjaxComment.commentForm).find('#url').attr('required') != 'undefined') {
                    VOIDPlus.alert(AjaxComment.noUrl);
                    AjaxComment.err();
                    return false;
                }
            }

            var textValue = $(AjaxComment.commentForm).find(AjaxComment.textarea).val().replace(/(^\s*)|(\s*$)/g, '');//检查空格信息
            if (textValue == null || textValue == '') {
                VOIDPlus.alert(AjaxComment.noContent);
                AjaxComment.err();
                return false;
            }
            $(AjaxComment.submitBtn).html('提交中');
            $.ajax({
                url: $(AjaxComment.commentForm).attr('action'),
                type: $(AjaxComment.commentForm).attr('method'),
                data: $(AjaxComment.commentForm).serializeArray(),
                error: function () {
                    VOIDPlus.alert('提交失败！请重试。');
                    $(AjaxComment.submitBtn).html('提交评论');
                    AjaxComment.err();
                    return false;
                },
                success: function (data) { //成功取到数据
                    try {
                        if (!$(AjaxComment.commentList, data).length) {
                            var msg = '提交失败！请重试。' + $($(data)[7]).text();
                            VOIDPlus.alert(msg);
                            $(AjaxComment.submitBtn).html('提交评论');
                            AjaxComment.err();
                            return false;
                        } else {
                            AjaxComment.newID = $(AjaxComment.commentList, data).html().match(/id="?comment-\d+/g).join().match(/\d+/g).sort(function (a, b) {
                                return a - b;
                            }).pop();

                            if ($('.pager .prev').length && AjaxComment.parentID == '') {
                                // 在分页对文章发表评论，无法取得最新评论内容
                                VOIDPlus.alert('评论成功！请回到评论第一页查看。');
                                AjaxComment.newID = '';
                                AjaxComment.parentID = '';
                                AjaxComment.finish();
                                return false;
                            }

                            var newCommentType = AjaxComment.parentID == '' ? 'comment-parent' : 'comment-child';
                            var newCommentData = '<div id="comment-' + AjaxComment.newID + '" style="opacity:0" class="comment-body ' + newCommentType + '">' + $(data).find('#comment-' + AjaxComment.newID).html() + '</div>';

                            // 当页面无评论，先添加一个评论容器
                            if ($(AjaxComment.commentList).length <= 0) {
                                $('#comments').append('<h3 class="comment-separator"><div class="comment-tab-current"><span class="comment-num">已有 <span class="num">0</span> 条评论</span></div></h3>')
                                    .append('<div class="comment-list"></div>');
                            }

                            if (AjaxComment.parentID == '') {
                                // 无父 id，直接对文章评论，插入到第一个 comment-list 头部
                                $('#comments>.comment-list').prepend(newCommentData);
                                VOIDPlus.alert('评论成功！');
                                AjaxComment.finish();
                                AjaxComment.newID = '';
                                return false;
                            } else {
                                if ($('#' + AjaxComment.parentID).hasClass('comment-parent')) {
                                    // 父评论是母评论
                                    if ($('#' + AjaxComment.parentID + ' > .comment-children').length > 0) {
                                        // 父评论已有子评论，插入到子评论列表头部
                                        $('#' + AjaxComment.parentID + ' > .comment-children > .comment-list').prepend(newCommentData);
                                    }
                                    else {
                                        // 父评论没有子评论，新建一层包裹
                                        newCommentData = '<div class="comment-children"><div class="comment-list">' + newCommentData + '</div></div>';
                                        $('#' + AjaxComment.parentID).append(newCommentData);
                                    }
                                } else {
                                    // 父评论是子评论，与父评论平级，并放在后面
                                    $('#' + AjaxComment.parentID).after(newCommentData);
                                }
                                VOIDPlus.alert('评论成功！');
                                AjaxComment.finish();
                                AjaxComment.parentID = '';
                                AjaxComment.newID = '';
                                return false;
                            }
                        }
                    } catch (e) {
                        window.location.reload();
                    }
                } // end success()
            }); // end ajax()
            return false;
        }); // end submit()
    }
};

(function () {
    $(document).ready(function () {
        VOIDPlus.init();
        if (VOIDPlusConfig.PJAX) {
            $(document).on('pjax:send', function () {
                VOIDPlus.beforePjax();
            });
    
            $(document).on('pjax:complete', function () {
                VOIDPlus.afterPjax();
            });
    
            $(document).on('pjax:end', function () {	
                VOIDPlus.endPjax();
            });
        }
    });

    function updateUptime() {
        var times = new Date().getTime() - Date.parse(VOIDPlusConfig.buildTime);
        times = Math.floor(times / 1000); // convert total milliseconds into total seconds
        var days = Math.floor(times / (60 * 60 * 24)); //separate days
        times %= 60 * 60 * 24; //subtract entire days
        var hours = Math.floor(times / (60 * 60)); //separate hours
        times %= 60 * 60; //subtract entire hours
        var minutes = Math.floor(times / 60); //separate minutes
        times %= 60; //subtract entire minutes
        var seconds = Math.floor(times / 1); // remainder is seconds
        $('#uptime').html(days + ' 天 ' + hours + ' 小时 ' + minutes + ' 分 ' + seconds + ' 秒 ');
    }
    // 立即刷新一次，避免 setInterval 首拍要等满 1 秒才出现内容
    updateUptime();
    window.setInterval(updateUptime, 1000);
})();
/* ===== Prism 语言扩展（2026-10-30）：补齐 nginx / ini 高亮 ===== */
!function(e){var n=/\$(?:\w[a-z\d]*(?:_[^\x00-\x1F\s"'\\()$]*)?|\{[^}\s"'\\]+\})/i;e.languages.nginx={comment:{pattern:/(^|[\s{};])#.*/,lookbehind:!0,greedy:!0},directive:{pattern:/(^|\s)\w(?:[^;{}"'\\\s]|\\.|"(?:[^"\\]|\\.)*"|'(?:[^'\\]|\\.)*'|\s+(?:#.*(?!.)|(?![#\s])))*?(?=\s*[;{])/,lookbehind:!0,greedy:!0,inside:{string:{pattern:/((?:^|[^\\])(?:\\\\)*)(?:"(?:[^"\\]|\\.)*"|'(?:[^'\\]|\\.)*')/,lookbehind:!0,greedy:!0,inside:{escape:{pattern:/\\["'\\nrt]/,alias:"entity"},variable:n}},comment:{pattern:/(\s)#.*/,lookbehind:!0,greedy:!0},keyword:{pattern:/^\S+/,greedy:!0},boolean:{pattern:/(\s)(?:off|on)(?!\S)/,lookbehind:!0},number:{pattern:/(\s)\d+[a-z]*(?!\S)/i,lookbehind:!0},variable:n}},punctuation:/[{};]/}}(Prism);
Prism.languages.ini={comment:{pattern:/(^[ \f\t\v]*)[#;][^\n\r]*/m,lookbehind:!0},section:{pattern:/(^[ \f\t\v]*)\[[^\n\r\]]*\]?/m,lookbehind:!0,inside:{"section-name":{pattern:/(^\[[ \f\t\v]*)[^ \f\t\v\]]+(?:[ \f\t\v]+[^ \f\t\v\]]+)*/,lookbehind:!0,alias:"selector"},punctuation:/\[|\]/}},key:{pattern:/(^[ \f\t\v]*)[^ \f\n\r\t\v=]+(?:[ \f\t\v]+[^ \f\n\r\t\v=]+)*(?=[ \f\t\v]*=)/m,lookbehind:!0,alias:"attr-name"},value:{pattern:/(=[ \f\t\v]*)[^ \f\n\r\t\v]+(?:[ \f\t\v]+[^ \f\n\r\t\v]+)*/,lookbehind:!0,alias:"attr-value",inside:{"inner-value":{pattern:/^("|').+(?=\1$)/,lookbehind:!0}}},punctuation:/=/};

/* ===== Prism 语言扩展（2026-10-30）：docker / 别名映射 ===== */
!function(e){var n="(?:[ \t]+(?![ \t])(?:<SP_BS>)?|<SP_BS>)".replace(/<SP_BS>/g,(function(){return"\\\\[\r\n](?:\\s|\\\\[\r\n]|#.*(?!.))*(?![\\s#]|\\\\[\r\n])"})),r="\"(?:[^\"\\\\\r\n]|\\\\(?:\r\n|[^]))*\"|'(?:[^'\\\\\r\n]|\\\\(?:\r\n|[^]))*'",t="--[\\w-]+=(?:<STR>|(?![\"'])(?:[^\\s\\\\]|\\\\.)+)".replace(/<STR>/g,(function(){return r})),o={pattern:RegExp(r),greedy:!0},i={pattern:/(^[ \t]*)#.*/m,lookbehind:!0,greedy:!0};function a(e,r){return e=e.replace(/<OPT>/g,(function(){return t})).replace(/<SP>/g,(function(){return n})),RegExp(e,r)}e.languages.docker={instruction:{pattern:/(^[ \t]*)(?:ADD|ARG|CMD|COPY|ENTRYPOINT|ENV|EXPOSE|FROM|HEALTHCHECK|LABEL|MAINTAINER|ONBUILD|RUN|SHELL|STOPSIGNAL|USER|VOLUME|WORKDIR)(?=\s)(?:\\.|[^\r\n\\])*(?:\\$(?:\s|#.*$)*(?![\s#])(?:\\.|[^\r\n\\])*)*/im,lookbehind:!0,greedy:!0,inside:{options:{pattern:a("(^(?:ONBUILD<SP>)?\\w+<SP>)<OPT>(?:<SP><OPT>)*","i"),lookbehind:!0,greedy:!0,inside:{property:{pattern:/(^|\s)--[\w-]+/,lookbehind:!0},string:[o,{pattern:/(=)(?!["'])(?:[^\s\\]|\\.)+/,lookbehind:!0}],operator:/\\$/m,punctuation:/=/}},keyword:[{pattern:a("(^(?:ONBUILD<SP>)?HEALTHCHECK<SP>(?:<OPT><SP>)*)(?:CMD|NONE)\\b","i"),lookbehind:!0,greedy:!0},{pattern:a("(^(?:ONBUILD<SP>)?FROM<SP>(?:<OPT><SP>)*(?!--)[^ \t\\\\]+<SP>)AS","i"),lookbehind:!0,greedy:!0},{pattern:a("(^ONBUILD<SP>)\\w+","i"),lookbehind:!0,greedy:!0},{pattern:/^\w+/,greedy:!0}],comment:i,string:o,variable:/\$(?:\w+|\{[^{}"'\\]*\})/,operator:/\\$/m}},comment:i},e.languages.dockerfile=e.languages.docker}(Prism);

/* ===== Prism 语言扩展（2026-10-30）：rust / typescript / kotlin / scala / groovy / perl / 通用汇编 ===== */
!function(e){for(var a="/\\*(?:[^*/]|\\*(?!/)|/(?!\\*)|<self>)*\\*/",t=0;t<2;t++)a=a.replace(/<self>/g,(function(){return a}));a=a.replace(/<self>/g,(function(){return"[^\\s\\S]"})),e.languages.rust={comment:[{pattern:RegExp("(^|[^\\\\])"+a),lookbehind:!0,greedy:!0},{pattern:/(^|[^\\:])\/\/.*/,lookbehind:!0,greedy:!0}],string:{pattern:/b?"(?:\\[\s\S]|[^\\"])*"|b?r(#*)"(?:[^"]|"(?!\1))*"\1/,greedy:!0},char:{pattern:/b?'(?:\\(?:x[0-7][\da-fA-F]|u\{(?:[\da-fA-F]_*){1,6}\}|.)|[^\\\r\n\t'])'/,greedy:!0},attribute:{pattern:/#!?\[(?:[^\[\]"]|"(?:\\[\s\S]|[^\\"])*")*\]/,greedy:!0,alias:"attr-name",inside:{string:null}},"closure-params":{pattern:/([=(,:]\s*|\bmove\s*)\|[^|]*\||\|[^|]*\|(?=\s*(?:\{|->))/,lookbehind:!0,greedy:!0,inside:{"closure-punctuation":{pattern:/^\||\|$/,alias:"punctuation"},rest:null}},"lifetime-annotation":{pattern:/'\w+/,alias:"symbol"},"fragment-specifier":{pattern:/(\$\w+:)[a-z]+/,lookbehind:!0,alias:"punctuation"},variable:/\$\w+/,"function-definition":{pattern:/(\bfn\s+)\w+/,lookbehind:!0,alias:"function"},"type-definition":{pattern:/(\b(?:enum|struct|trait|type|union)\s+)\w+/,lookbehind:!0,alias:"class-name"},"module-declaration":[{pattern:/(\b(?:crate|mod)\s+)[a-z][a-z_\d]*/,lookbehind:!0,alias:"namespace"},{pattern:/(\b(?:crate|self|super)\s*)::\s*[a-z][a-z_\d]*\b(?:\s*::(?:\s*[a-z][a-z_\d]*\s*::)*)?/,lookbehind:!0,alias:"namespace",inside:{punctuation:/::/}}],keyword:[/\b(?:Self|abstract|as|async|await|become|box|break|const|continue|crate|do|dyn|else|enum|extern|final|fn|for|if|impl|in|let|loop|macro|match|mod|move|mut|override|priv|pub|ref|return|self|static|struct|super|trait|try|type|typeof|union|unsafe|unsized|use|virtual|where|while|yield)\b/,/\b(?:bool|char|f(?:32|64)|[ui](?:8|16|32|64|128|size)|str)\b/],function:/\b[a-z_]\w*(?=\s*(?:::\s*<|\())/,macro:{pattern:/\b\w+!/,alias:"property"},constant:/\b[A-Z_][A-Z_\d]+\b/,"class-name":/\b[A-Z]\w*\b/,namespace:{pattern:/(?:\b[a-z][a-z_\d]*\s*::\s*)*\b[a-z][a-z_\d]*\s*::(?!\s*<)/,inside:{punctuation:/::/}},number:/\b(?:0x[\dA-Fa-f](?:_?[\dA-Fa-f])*|0o[0-7](?:_?[0-7])*|0b[01](?:_?[01])*|(?:(?:\d(?:_?\d)*)?\.)?\d(?:_?\d)*(?:[Ee][+-]?\d+)?)(?:_?(?:f32|f64|[iu](?:8|16|32|64|size)?))?\b/,boolean:/\b(?:false|true)\b/,punctuation:/->|\.\.=|\.{1,3}|::|[{}[\];(),:]/,operator:/[-+*\/%!^]=?|=[=>]?|&[&=]?|\|[|=]?|<<?=?|>>?=?|[@?]/},e.languages.rust["closure-params"].inside.rest=e.languages.rust,e.languages.rust.attribute.inside.string=e.languages.rust.string}(Prism);
!function(e){e.languages.typescript=e.languages.extend("javascript",{"class-name":{pattern:/(\b(?:class|extends|implements|instanceof|interface|new|type)\s+)(?!keyof\b)(?!\s)[_$a-zA-Z\xA0-\uFFFF](?:(?!\s)[$\w\xA0-\uFFFF])*(?:\s*<(?:[^<>]|<(?:[^<>]|<[^<>]*>)*>)*>)?/,lookbehind:!0,greedy:!0,inside:null},builtin:/\b(?:Array|Function|Promise|any|boolean|console|never|number|string|symbol|unknown)\b/}),e.languages.typescript.keyword.push(/\b(?:abstract|declare|is|keyof|readonly|require)\b/,/\b(?:asserts|infer|interface|module|namespace|type)\b(?=\s*(?:[{_$a-zA-Z\xA0-\uFFFF]|$))/,/\btype\b(?=\s*(?:[\{*]|$))/),delete e.languages.typescript.parameter,delete e.languages.typescript["literal-property"];var s=e.languages.extend("typescript",{});delete s["class-name"],e.languages.typescript["class-name"].inside=s,e.languages.insertBefore("typescript","function",{decorator:{pattern:/@[$\w\xA0-\uFFFF]+/,inside:{at:{pattern:/^@/,alias:"operator"},function:/^[\s\S]+/}},"generic-function":{pattern:/#?(?!\s)[_$a-zA-Z\xA0-\uFFFF](?:(?!\s)[$\w\xA0-\uFFFF])*\s*<(?:[^<>]|<(?:[^<>]|<[^<>]*>)*>)*>(?=\s*\()/,greedy:!0,inside:{function:/^#?(?!\s)[_$a-zA-Z\xA0-\uFFFF](?:(?!\s)[$\w\xA0-\uFFFF])*/,generic:{pattern:/<[\s\S]+/,alias:"class-name",inside:s}}}}),e.languages.ts=e.languages.typescript}(Prism);
!function(n){n.languages.kotlin=n.languages.extend("clike",{keyword:{pattern:/(^|[^.])\b(?:abstract|actual|annotation|as|break|by|catch|class|companion|const|constructor|continue|crossinline|data|do|dynamic|else|enum|expect|external|final|finally|for|fun|get|if|import|in|infix|init|inline|inner|interface|internal|is|lateinit|noinline|null|object|open|operator|out|override|package|private|protected|public|reified|return|sealed|set|super|suspend|tailrec|this|throw|to|try|typealias|val|var|vararg|when|where|while)\b/,lookbehind:!0},function:[{pattern:/(?:`[^\r\n`]+`|\b\w+)(?=\s*\()/,greedy:!0},{pattern:/(\.)(?:`[^\r\n`]+`|\w+)(?=\s*\{)/,lookbehind:!0,greedy:!0}],number:/\b(?:0[xX][\da-fA-F]+(?:_[\da-fA-F]+)*|0[bB][01]+(?:_[01]+)*|\d+(?:_\d+)*(?:\.\d+(?:_\d+)*)?(?:[eE][+-]?\d+(?:_\d+)*)?[fFL]?)\b/,operator:/\+[+=]?|-[-=>]?|==?=?|!(?:!|==?)?|[\/*%<>]=?|[?:]:?|\.\.|&&|\|\||\b(?:and|inv|or|shl|shr|ushr|xor)\b/}),delete n.languages.kotlin["class-name"];var e={"interpolation-punctuation":{pattern:/^\$\{?|\}$/,alias:"punctuation"},expression:{pattern:/[\s\S]+/,inside:n.languages.kotlin}};n.languages.insertBefore("kotlin","string",{"string-literal":[{pattern:/"""(?:[^$]|\$(?:(?!\{)|\{[^{}]*\}))*?"""/,alias:"multiline",inside:{interpolation:{pattern:/\$(?:[a-z_]\w*|\{[^{}]*\})/i,inside:e},string:/[\s\S]+/}},{pattern:/"(?:[^"\\\r\n$]|\\.|\$(?:(?!\{)|\{[^{}]*\}))*"/,alias:"singleline",inside:{interpolation:{pattern:/((?:^|[^\\])(?:\\{2})*)\$(?:[a-z_]\w*|\{[^{}]*\})/i,lookbehind:!0,inside:e},string:/[\s\S]+/}}],char:{pattern:/'(?:[^'\\\r\n]|\\(?:.|u[a-fA-F0-9]{0,4}))'/,greedy:!0}}),delete n.languages.kotlin.string,n.languages.insertBefore("kotlin","keyword",{annotation:{pattern:/\B@(?:\w+:)?(?:[A-Z]\w*|\[[^\]]+\])/,alias:"builtin"}}),n.languages.insertBefore("kotlin","function",{label:{pattern:/\b\w+@|@\w+\b/,alias:"symbol"}}),n.languages.kt=n.languages.kotlin,n.languages.kts=n.languages.kotlin}(Prism);
Prism.languages.scala=Prism.languages.extend("java",{"triple-quoted-string":{pattern:/"""[\s\S]*?"""/,greedy:!0,alias:"string"},string:{pattern:/("|')(?:\\.|(?!\1)[^\\\r\n])*\1/,greedy:!0},keyword:/<-|=>|\b(?:abstract|case|catch|class|def|derives|do|else|enum|extends|extension|final|finally|for|forSome|given|if|implicit|import|infix|inline|lazy|match|new|null|object|opaque|open|override|package|private|protected|return|sealed|self|super|this|throw|trait|transparent|try|type|using|val|var|while|with|yield)\b/,number:/\b0x(?:[\da-f]*\.)?[\da-f]+|(?:\b\d+(?:\.\d*)?|\B\.\d+)(?:e\d+)?[dfl]?/i,builtin:/\b(?:Any|AnyRef|AnyVal|Boolean|Byte|Char|Double|Float|Int|Long|Nothing|Short|String|Unit)\b/,symbol:/'[^\d\s\\]\w*/}),Prism.languages.insertBefore("scala","triple-quoted-string",{"string-interpolation":{pattern:/\b[a-z]\w*(?:"""(?:[^$]|\$(?:[^{]|\{(?:[^{}]|\{[^{}]*\})*\}))*?"""|"(?:[^$"\r\n]|\$(?:[^{]|\{(?:[^{}]|\{[^{}]*\})*\}))*")/i,greedy:!0,inside:{id:{pattern:/^\w+/,greedy:!0,alias:"function"},escape:{pattern:/\\\$"|\$[$"]/,greedy:!0,alias:"symbol"},interpolation:{pattern:/\$(?:\w+|\{(?:[^{}]|\{[^{}]*\})*\})/,greedy:!0,inside:{punctuation:/^\$\{?|\}$/,expression:{pattern:/[\s\S]+/,inside:Prism.languages.scala}}},string:/[\s\S]+/}}}),delete Prism.languages.scala["class-name"],delete Prism.languages.scala.function,delete Prism.languages.scala.constant;
!function(e){var n={pattern:/((?:^|[^\\$])(?:\\{2})*)\$(?:\w+|\{[^{}]*\})/,lookbehind:!0,inside:{"interpolation-punctuation":{pattern:/^\$\{?|\}$/,alias:"punctuation"},expression:{pattern:/[\s\S]+/,inside:null}}};e.languages.groovy=e.languages.extend("clike",{string:{pattern:/'''(?:[^\\]|\\[\s\S])*?'''|'(?:\\.|[^\\'\r\n])*'/,greedy:!0},keyword:/\b(?:abstract|as|assert|boolean|break|byte|case|catch|char|class|const|continue|def|default|do|double|else|enum|extends|final|finally|float|for|goto|if|implements|import|in|instanceof|int|interface|long|native|new|package|private|protected|public|return|short|static|strictfp|super|switch|synchronized|this|throw|throws|trait|transient|try|void|volatile|while)\b/,number:/\b(?:0b[01_]+|0x[\da-f_]+(?:\.[\da-f_p\-]+)?|[\d_]+(?:\.[\d_]+)?(?:e[+-]?\d+)?)[glidf]?\b/i,operator:{pattern:/(^|[^.])(?:~|==?~?|\?[.:]?|\*(?:[.=]|\*=?)?|\.[@&]|\.\.<|\.\.(?!\.)|-[-=>]?|\+[+=]?|!=?|<(?:<=?|=>?)?|>(?:>>?=?|=)?|&[&=]?|\|[|=]?|\/=?|\^=?|%=?)/,lookbehind:!0},punctuation:/\.+|[{}[\];(),:$]/}),e.languages.insertBefore("groovy","string",{shebang:{pattern:/#!.+/,alias:"comment",greedy:!0},"interpolation-string":{pattern:/"""(?:[^\\]|\\[\s\S])*?"""|(["/])(?:\\.|(?!\1)[^\\\r\n])*\1|\$\/(?:[^/$]|\$(?:[/$]|(?![/$]))|\/(?!\$))*\/\$/,greedy:!0,inside:{interpolation:n,string:/[\s\S]+/}}}),e.languages.insertBefore("groovy","punctuation",{"spock-block":/\b(?:and|cleanup|expect|given|setup|then|when|where):/}),e.languages.insertBefore("groovy","function",{annotation:{pattern:/(^|[^.])@\w+/,lookbehind:!0,alias:"punctuation"}}),n.inside.expression.inside=e.languages.groovy}(Prism);
!function(e){var n="(?:\\((?:[^()\\\\]|\\\\[^])*\\)|\\{(?:[^{}\\\\]|\\\\[^])*\\}|\\[(?:[^[\\]\\\\]|\\\\[^])*\\]|<(?:[^<>\\\\]|\\\\[^])*>)";e.languages.perl={comment:[{pattern:/(^\s*)=\w[\s\S]*?=cut.*/m,lookbehind:!0,greedy:!0},{pattern:/(^|[^\\$])#.*/,lookbehind:!0,greedy:!0}],string:[{pattern:RegExp("\\b(?:q|qq|qw|qx)(?![a-zA-Z0-9])\\s*(?:"+["([^a-zA-Z0-9\\s{(\\[<])(?:(?!\\1)[^\\\\]|\\\\[^])*\\1","([a-zA-Z0-9])(?:(?!\\2)[^\\\\]|\\\\[^])*\\2",n].join("|")+")"),greedy:!0},{pattern:/("|`)(?:(?!\1)[^\\]|\\[\s\S])*\1/,greedy:!0},{pattern:/'(?:[^'\\\r\n]|\\.)*'/,greedy:!0}],regex:[{pattern:RegExp("\\b(?:m|qr)(?![a-zA-Z0-9])\\s*(?:"+["([^a-zA-Z0-9\\s{(\\[<])(?:(?!\\1)[^\\\\]|\\\\[^])*\\1","([a-zA-Z0-9])(?:(?!\\2)[^\\\\]|\\\\[^])*\\2",n].join("|")+")[msixpodualngc]*"),greedy:!0},{pattern:RegExp("(^|[^-])\\b(?:s|tr|y)(?![a-zA-Z0-9])\\s*(?:"+["([^a-zA-Z0-9\\s{(\\[<])(?:(?!\\2)[^\\\\]|\\\\[^])*\\2(?:(?!\\2)[^\\\\]|\\\\[^])*\\2","([a-zA-Z0-9])(?:(?!\\3)[^\\\\]|\\\\[^])*\\3(?:(?!\\3)[^\\\\]|\\\\[^])*\\3",n+"\\s*"+n].join("|")+")[msixpodualngcer]*"),lookbehind:!0,greedy:!0},{pattern:/\/(?:[^\/\\\r\n]|\\.)*\/[msixpodualngc]*(?=\s*(?:$|[\r\n,.;})&|\-+*~<>!?^]|(?:and|cmp|eq|ge|gt|le|lt|ne|not|or|x|xor)\b))/,greedy:!0}],variable:[/[&*$@%]\{\^[A-Z]+\}/,/[&*$@%]\^[A-Z_]/,/[&*$@%]#?(?=\{)/,/[&*$@%]#?(?:(?:::)*'?(?!\d)[\w$]+(?![\w$]))+(?:::)*/,/[&*$@%]\d+/,/(?!%=)[$@%][!"#$%&'()*+,\-.\/:;<=>?@[\\\]^_`{|}~]/],filehandle:{pattern:/<(?![<=])\S*?>|\b_\b/,alias:"symbol"},"v-string":{pattern:/v\d+(?:\.\d+)*|\d+(?:\.\d+){2,}/,alias:"string"},function:{pattern:/(\bsub[ \t]+)\w+/,lookbehind:!0},keyword:/\b(?:any|break|continue|default|delete|die|do|else|elsif|eval|for|foreach|given|goto|if|last|local|my|next|our|package|print|redo|require|return|say|state|sub|switch|undef|unless|until|use|when|while)\b/,number:/\b(?:0x[\dA-Fa-f](?:_?[\dA-Fa-f])*|0b[01](?:_?[01])*|(?:(?:\d(?:_?\d)*)?\.)?\d(?:_?\d)*(?:[Ee][+-]?\d+)?)\b/,operator:/-[rwxoRWXOezsfdlpSbctugkTBMAC]\b|\+[+=]?|-[-=>]?|\*\*?=?|\/\/?=?|=[=~>]?|~[~=]?|\|\|?=?|&&?=?|<(?:=>?|<=?)?|>>?=?|![~=]?|[%^]=?|\.(?:=|\.\.?)?|[\\?]|\bx(?:=|\b)|\b(?:and|cmp|eq|ge|gt|le|lt|ne|not|or|xor)\b/,punctuation:/[{}[\];(),:]/}}(Prism);
/* 通用汇编语法（x86 / ARM 兼容），含 asm/assembly/nasm/x86/arm 别名 */
(function () {
    if (typeof Prism === 'undefined') return;
    var asmRegister = /%(?:[er]?(?:a|b|c|d)x|[er]?(?:si|di|bp|sp)|[re]ip|cs|ds|es|fs|gs|ss)|(?:\b(?:r(?:1[0-5]|[0-9])|[xyz]mm(?:[12][0-9]|3[01]|[0-9])|w(?:1[0-5]|[0-9])|x(?:1[0-5]|[0-9])|wzr|xzr|lr|fp|pc|sp)\b)/i;
    Prism.languages.asm = {
        'comment': [
            { pattern: /(^|[^\\:])\/\/.*/, lookbehind: true, greedy: true },
            { pattern: /(^|[^\\])\/\*[\s\S]*?(?:\*\/|$)/, lookbehind: true, greedy: true },
            { pattern: /[#;][^\n\r]*/, greedy: true }
        ],
        'string': { pattern: /(["'`])(?:\\.|(?!\1)[^\\\r\n])*\1/, greedy: true },
        'directive': { pattern: /^\s*[.][a-z_][\w.]*/im, alias: 'keyword' },
        'label': { pattern: /^\s*[A-Za-z_.$][\w.$]*:/m, alias: 'constant' },
        'register': { pattern: asmRegister, alias: 'variable' },
        'opcode': {
            pattern: /\b(?:mov[a-z]*|lea|push|pop|call|ret[n]?|leave|enter|nop|syscall|sysenter|int|loop|cmps[bwlq]?|test|cmp|add|sub|i?mul|i?div|inc|dec|and|or|xor|not|neg|shl|shr|sal|sar|rol|ror|shld|shrd|cmov[a-z]+|set[a-z]+|movz[bwlq]?|ldr[a-z]*|str[a-z]*|stp|ldp|adr[p]?|cbz|cbnz|tbz|tbnz|svc|blr?|b\.?(?:eq|ne|lt|le|gt|ge|hi|lo|hs|ls|mi|pl|vs|vc|cc|cs)?|j(?:mp|e|ne|z|nz|g|ge|l|le|a|ae|b|be|s|ns|o|no|p|np|c|nc|cxz|ecxz))\b/i,
            alias: 'function'
        },
        'number': /\b(?:0x[0-9a-f]+|\d+(?:\.\d+)?)\b/i,
        'punctuation': /[,:[\]()]/
    };
    Prism.languages.assembly = Prism.languages.asm;
    Prism.languages.nasm = Prism.languages.asm;
    Prism.languages.x86 = Prism.languages.asm;
    Prism.languages.arm = Prism.languages.asm;
    if (Prism.languages.rust) { Prism.languages.rs = Prism.languages.rust; }
    if (Prism.languages.go) { Prism.languages.golang = Prism.languages.go; }
}());
