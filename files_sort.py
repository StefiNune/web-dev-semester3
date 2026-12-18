import sys
from pathlib import Path


def files_sort(directory):
    files = (path for path in Path(directory).iterdir() if path.is_file())
    return [path.name for path in sorted(files, key=lambda path: (path.suffix, path.name))]


if __name__ == '__main__':
    print(*files_sort(sys.argv[1]), sep='\n')

