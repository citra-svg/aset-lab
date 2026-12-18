# Pemeriksa kasar keseimbangan tanda kurung PHP (tanpa PHP terpasang). Bukan pengganti `php -l`.
import sys, re, glob
def cek(path):
    s = open(path, encoding='utf-8').read()
    i, n, mode = 0, len(s), 'html'
    st = []; line = 1
    pairs = {')': '(', ']': '[', '}': '{'}
    while i < n:
        c = s[i]
        if c == '\n': line += 1
        if mode == 'html':
            if s.startswith('<?php', i): mode = 'php'; i += 5; continue
            if s.startswith('<?=', i): mode = 'php'; i += 3; continue
            i += 1; continue
        if s.startswith('?>', i): mode = 'html'; i += 2; continue
        if s.startswith('//', i) or c == '#':
            j = s.find('\n', i); j = n if j < 0 else j
            k = s.find('?>', i, j)
            i = k if k >= 0 else j; continue
        if s.startswith('/*', i):
            j = s.find('*/', i + 2); line += s.count('\n', i, j); i = j + 2; continue
        if c in '\'"':
            q = c; i += 1
            while i < n and s[i] != q:
                if s[i] == '\\': i += 1
                if i < n and s[i] == '\n': line += 1
                i += 1
            i += 1; continue
        if c in '([{': st.append((c, line))
        elif c in ')]}':
            if not st or st[-1][0] != pairs[c]:
                return f'{path}:{line}: tidak seimbang pada {c}'
            st.pop()
        i += 1
    if st: return f'{path}: kurung {st[-1][0]} dari baris {st[-1][1]} tidak ditutup'
    return None
bad = [r for r in (cek(f) for f in sorted(glob.glob('*.php') + glob.glob('includes/*.php'))) if r]
print('\n'.join(bad) if bad else 'Semua berkas seimbang.')
