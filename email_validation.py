import re


def fun(s):
    return re.fullmatch(r'[A-Za-z0-9_-]+@[A-Za-z0-9]+\.[A-Za-z]{1,3}', s) is not None


def filter_mail(emails):
    return list(filter(fun, emails))


if __name__ == '__main__':
    n = int(input())
    emails = [input() for _ in range(n)]
    print(sorted(filter_mail(emails)))

