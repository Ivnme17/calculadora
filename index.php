<?php

declare(strict_types=1);

?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Calculadora</title>
    <style>
        :root {
            color-scheme: light;
        }
        body {
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
            margin: 0;
            background: #0b1220;
            color: #e5e7eb;
            min-height: 100vh;
            display: grid;
            place-items: center;
        }
        .calc {
            width: min(360px, 92vw);
            background: #111827;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 16px;
            padding: 16px;
            box-shadow: 0 18px 50px rgba(0,0,0,.45);
        }
        .display {
            background: #0b1220;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 12px;
            padding: 14px 12px;
            min-height: 56px;
            display: grid;
            gap: 6px;
            margin-bottom: 12px;
        }
        .display .expr {
            font-size: 12px;
            color: rgba(229,231,235,.70);
            text-align: right;
            min-height: 16px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .display input {
            width: 100%;
            box-sizing: border-box;
            background: transparent;
            border: 0;
            outline: none;
            color: #e5e7eb;
            font-size: 34px;
            text-align: right;
            font-variant-numeric: tabular-nums;
            padding: 0;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
        }
        button {
            border: 1px solid rgba(255,255,255,.08);
            background: rgba(255,255,255,.04);
            color: #e5e7eb;
            padding: 14px 10px;
            border-radius: 12px;
            font-size: 18px;
            cursor: pointer;
            user-select: none;
        }
        button:active {
            transform: translateY(1px);
        }
        .op {
            background: rgba(99,102,241,.18);
            border-color: rgba(99,102,241,.35);
        }
        .eq {
            background: rgba(16,185,129,.18);
            border-color: rgba(16,185,129,.35);
        }
        .danger {
            background: rgba(239,68,68,.18);
            border-color: rgba(239,68,68,.35);
        }
        .wide {
            grid-column: span 2;
        }
        .hint {
            margin-top: 10px;
            font-size: 12px;
            color: rgba(229,231,235,.65);
            line-height: 1.35;
        }
        .hint code { color: #c7d2fe; }
    </style>
</head>
<body>
    <div class="calc" role="application" aria-label="Calculadora">
        <div class="display">
            <div class="expr" id="expr"></div>
            <input id="screen" inputmode="numeric" autocomplete="off" value="0" aria-label="Pantalla" readonly />
        </div>

        <div class="grid">
            <button class="danger" data-action="clear">C</button>
            <button data-action="back">⌫</button>
            <button class="op" data-op="divide">÷</button>
            <button class="op" data-op="multiply">×</button>

            <button data-digit="7">7</button>
            <button data-digit="8">8</button>
            <button data-digit="9">9</button>
            <button class="op" data-op="subtract">−</button>

            <button data-digit="4">4</button>
            <button data-digit="5">5</button>
            <button data-digit="6">6</button>
            <button class="op" data-op="add">+</button>

            <button data-digit="1">1</button>
            <button data-digit="2">2</button>
            <button data-digit="3">3</button>
            <button class="eq" data-action="equals">=</button>

            <button class="wide" data-digit="0">0</button>
            <button data-action="sign">±</button>
        </div>

        <div class="hint">
            Funciona como calculadora real (enter para <code>=</code>, escape para <code>C</code>). Backend: SOAP 1.1.
        </div>
    </div>

    <script>
        const screen = document.getElementById('screen');
        const expr = document.getElementById('expr');

        let current = '0';
        let stored = null;
        let pendingOp = null;
        let waitingNewNumber = false;
        let lastOp = null;
        let lastB = null;
        let busy = false;

        function setScreen(v) {
            screen.value = v;
        }

        function setExpr(v) {
            expr.textContent = v;
        }

        function normalizeIntString(s) {
            if (s === '' || s === '-') return '0';
            const n = Number.parseInt(s, 10);
            if (Number.isNaN(n)) return '0';
            return String(n);
        }

        function opSymbol(op) {
            switch (op) {
                case 'add': return '+';
                case 'subtract': return '−';
                case 'multiply': return '×';
                case 'divide': return '÷';
                default: return '';
            }
        }

        function updateExpr() {
            const left = stored === null ? '' : String(stored);
            const op = pendingOp ? opSymbol(pendingOp) : '';
            const right = (!waitingNewNumber && pendingOp) ? current : '';
            const parts = [left, op, right].filter(Boolean);
            setExpr(parts.join(' '));
        }

        function inputDigit(d) {
            if (busy) return;
            if (waitingNewNumber) {
                current = String(d);
                waitingNewNumber = false;
            } else {
                current = current === '0' ? String(d) : current + String(d);
            }
            current = normalizeIntString(current);
            setScreen(current);
            updateExpr();
        }

        function clearAll() {
            if (busy) return;
            current = '0';
            stored = null;
            pendingOp = null;
            waitingNewNumber = false;
            lastOp = null;
            lastB = null;
            setScreen(current);
            setExpr('');
        }

        function backspace() {
            if (busy) return;
            if (waitingNewNumber) return;
            if (current.length <= 1) {
                current = '0';
            } else {
                current = current.slice(0, -1);
                if (current === '-' || current === '') current = '0';
            }
            current = normalizeIntString(current);
            setScreen(current);
            updateExpr();
        }

        function toggleSign() {
            if (busy) return;
            if (waitingNewNumber) {
                current = '0';
                waitingNewNumber = false;
            }
            if (current === '0') return;
            current = current.startsWith('-') ? current.slice(1) : '-' + current;
            current = normalizeIntString(current);
            setScreen(current);
            updateExpr();
        }

        async function compute(op, a, b) {
            const res = await fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ op, a, b }),
            });

            const payload = await res.json().catch(() => null);
            if (!payload || payload.ok !== true) {
                const msg = payload && payload.error ? payload.error : 'Error';
                throw new Error(msg);
            }
            return payload.result;
        }

        async function applyOp(nextOp) {
            if (busy) return;

            const curInt = Number.parseInt(current, 10);
            if (Number.isNaN(curInt)) return;

            if (pendingOp === null) {
                stored = curInt;
                pendingOp = nextOp;
                waitingNewNumber = true;
                updateExpr();
                return;
            }

            if (waitingNewNumber) {
                pendingOp = nextOp;
                updateExpr();
                return;
            }

            try {
                busy = true;
                const result = await compute(pendingOp, stored, curInt);
                stored = result;
                current = String(result);
                setScreen(current);
                pendingOp = nextOp;
                waitingNewNumber = true;
                updateExpr();
            } catch (e) {
                setExpr(String(e.message || e));
                waitingNewNumber = true;
            } finally {
                busy = false;
            }
        }

        async function equals() {
            if (busy) return;

            const curInt = Number.parseInt(current, 10);
            if (Number.isNaN(curInt)) return;

            if (pendingOp === null) {
                if (lastOp && lastB !== null && stored !== null) {
                    try {
                        busy = true;
                        const result = await compute(lastOp, stored, lastB);
                        stored = result;
                        current = String(result);
                        setScreen(current);
                        setExpr('');
                    } catch (e) {
                        setExpr(String(e.message || e));
                    } finally {
                        busy = false;
                    }
                }
                return;
            }

            const a = stored === null ? 0 : stored;
            const b = waitingNewNumber ? (lastB ?? a) : curInt;

            try {
                busy = true;
                const result = await compute(pendingOp, a, b);
                lastOp = pendingOp;
                lastB = b;
                stored = result;
                pendingOp = null;
                waitingNewNumber = true;
                current = String(result);
                setScreen(current);
                setExpr('');
            } catch (e) {
                setExpr(String(e.message || e));
                waitingNewNumber = true;
            } finally {
                busy = false;
            }
        }

        document.querySelector('.grid').addEventListener('click', (ev) => {
            const btn = ev.target.closest('button');
            if (!btn) return;

            const digit = btn.getAttribute('data-digit');
            const op = btn.getAttribute('data-op');
            const action = btn.getAttribute('data-action');

            if (digit !== null) inputDigit(digit);
            else if (op) applyOp(op);
            else if (action === 'clear') clearAll();
            else if (action === 'back') backspace();
            else if (action === 'equals') equals();
            else if (action === 'sign') toggleSign();
        });

        window.addEventListener('keydown', (ev) => {
            if (ev.key >= '0' && ev.key <= '9') {
                inputDigit(ev.key);
                return;
            }
            if (ev.key === '+') applyOp('add');
            else if (ev.key === '-') applyOp('subtract');
            else if (ev.key === '*') applyOp('multiply');
            else if (ev.key === '/') applyOp('divide');
            else if (ev.key === 'Enter' || ev.key === '=') equals();
            else if (ev.key === 'Backspace') backspace();
            else if (ev.key === 'Escape') clearAll();
        });

        setScreen(current);
        setExpr('');
    </script>
</body>
</html>
