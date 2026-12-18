import os
import sys
from pathlib import Path
from itertools import islice


def file_search(filename, directory=None):
    if directory is None:
        directory = Path(__file__).resolve().parent
    for root, dirs, filenames in os.walk(directory):
        dirs.sort()
        if filename in filenames:
            with open(Path(root) / filename, encoding='utf-8') as file:
                return ''.join(islice(file, 5))
    return f'Файл {filename} не найден'


if __name__ == '__main__':
    print(file_search(sys.argv[1]), end='')

