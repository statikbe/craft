#!/usr/bin/env python3
"""Regenerates transcript(.en).md from script(.en).md: python3 course/tools/transcript.py <video folder>... [--lang en]"""
import sys
lang = 'en' if '--lang' in sys.argv and sys.argv[sys.argv.index('--lang') + 1] == 'en' else 'nl'
suffix = '.en' if lang == 'en' else ''
for d in [a for a in sys.argv[1:] if not a.startswith('--') and a != 'en']:
    lines = open(f'{d}/script{suffix}.md').read().splitlines()
    voices = [l[len('Voice:'):].strip() for l in lines if l.startswith('Voice:')]
    open(f'{d}/transcript{suffix}.md', 'w').write(lines[0] + '\n\n' + '\n\n'.join(voices) + '\n')
