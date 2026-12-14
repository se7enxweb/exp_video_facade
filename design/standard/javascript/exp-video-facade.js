/*!
 * exp_video_facade: swaps a video's poster for the provider's player when the visitor presses play.
 * Nothing is loaded from the provider before that. No dependencies, ES5, safe to load more than once.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function (window, document) {
    'use strict';
    if (window.expVideoFacade) {
        return;
    }

    var preconnected = {};

    function closest(el, selector) {
        while (el && el.nodeType === 1) {
            if ((el.matches || el.msMatchesSelector || el.webkitMatchesSelector).call(el, selector)) {
                return el;
            }
            el = el.parentNode;
        }
        return null;
    }

    function play(root) {
        if (!root || root.getAttribute('data-exp-vf-active') === '1') {
            return false;
        }
        var src = root.getAttribute('data-exp-vf-src') || '';
        // only the two player hosts the server writes; anything else is ignored
        if (!/^https:\/\/(www\.youtube-nocookie\.com|www\.youtube\.com|player\.vimeo\.com)\//.test(src)) {
            return false;
        }
        var stage = root.querySelector('.exp-vf__stage');
        if (!stage) {
            return false;
        }
        var frame = document.createElement('iframe');
        frame.className = 'exp-vf__frame';
        frame.src = src;
        frame.title = root.getAttribute('data-exp-vf-frame-title') || '';
        frame.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen');
        frame.setAttribute('allowfullscreen', '');
        frame.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
        root.setAttribute('data-exp-vf-active', '1');
        root.className += ' exp-vf--active';
        while (stage.firstChild) {
            stage.removeChild(stage.firstChild);
        }
        stage.appendChild(frame);
        // keyboard and screen reader users continue inside the player
        try { frame.focus(); } catch (e) { /* older browsers */ }
        return true;
    }

    function preconnect(root) {
        if (!root || !root.hasAttribute('data-exp-vf-preconnect')) {
            return;
        }
        var m = /^(https:\/\/[^\/]+)\//.exec(root.getAttribute('data-exp-vf-src') || '');
        if (!m || preconnected[m[1]]) {
            return;
        }
        preconnected[m[1]] = true;
        var link = document.createElement('link');
        link.rel = 'preconnect';
        link.href = m[1];
        document.head.appendChild(link);
    }

    function init(scope) {
        var links = (scope || document).querySelectorAll('[data-exp-vf] .exp-vf__play');
        for (var i = 0; i < links.length; i++) {
            // a button for assistive technology; still a real link without this script
            links[i].setAttribute('role', 'button');
        }
    }

    document.addEventListener('click', function (event) {
        var link = closest(event.target, '.exp-vf__play');
        if (!link || event.defaultPrevented) {
            return;
        }
        // a modified click opens the provider's page in a new tab, as for any link
        if (event.button > 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }
        if (play(closest(link, '[data-exp-vf]'))) {
            event.preventDefault();
        }
    });

    document.addEventListener('keydown', function (event) {
        // role="button" promises Space as well as Enter
        if (event.key !== ' ' && event.key !== 'Spacebar' && event.keyCode !== 32) {
            return;
        }
        var link = closest(event.target, '.exp-vf__play');
        if (link && play(closest(link, '[data-exp-vf]'))) {
            event.preventDefault();
        }
    });

    document.addEventListener('pointerover', function (event) {
        var link = closest(event.target, '.exp-vf__play');
        if (link) {
            preconnect(closest(link, '[data-exp-vf]'));
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { init(document); });
    } else {
        init(document);
    }

    // for pages that insert content later (load more, modals): expVideoFacade.init(container)
    window.expVideoFacade = { init: init, play: play };
})(window, document);
