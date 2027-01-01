#!/usr/bin/env python3
"""Pack a checkout as the delivery mod_sideline-<version>.zip: the whole code base below sideline/, files 0644.

Usage: python3 tools/ci-local/package.py <checkout made by checkout.sh> <output directory>

All entries carry the time of packing. Until 0.4.8 every delivery carried the same fixed time; git compares size and
time before it reads a file, so a file whose size had not changed either (version.php, README.md) was taken for
unchanged after copying the ZIP over the repository and was not committed (#40).
"""
import os
import re
import sys
import time
import zipfile


def main(source, target):
    """Write the ZIP and print its name."""
    with open(os.path.join(source, 'version.php'), encoding='utf-8') as handle:
        version = re.search(r'^\$plugin->version\s*=\s*(\d{10});', handle.read(), re.M).group(1)
    now = time.localtime()[:6]
    output = os.path.join(target, 'mod_sideline-%s.zip' % version)
    with zipfile.ZipFile(output, 'w', zipfile.ZIP_DEFLATED, compresslevel=9) as archive:
        for directory, names, files in os.walk(source):
            names[:] = sorted(name for name in names if name not in ('.git', 'node_modules', '__pycache__'))
            relative = os.path.relpath(directory, source).replace(os.sep, '/')
            prefix = 'sideline/' if relative == '.' else 'sideline/%s/' % relative
            for name in [''] + sorted(files):
                info = zipfile.ZipInfo(prefix + name, now)
                info.create_system = 3
                info.compress_type = zipfile.ZIP_DEFLATED
                if name:
                    info.external_attr = 0o100644 << 16
                    with open(os.path.join(directory, name), 'rb') as handle:
                        archive.writestr(info, handle.read())
                else:
                    info.external_attr = (0o40755 << 16) | 0x10
                    archive.writestr(info, b'')
    print(output)


if __name__ == '__main__':
    main(sys.argv[1], sys.argv[2])
