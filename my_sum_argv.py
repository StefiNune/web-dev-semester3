import sys
from my_sum import my_sum


def main(args):
    numbers = [int(arg) if arg.lstrip('+-').isdigit() else float(arg) for arg in args]
    result = my_sum(*numbers)
    print(result)


if __name__ == '__main__':
    main(sys.argv[1:])

