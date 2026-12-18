import math
import random
import subprocess
import sys
from pathlib import Path

import pytest

from fact import fact_rec, fact_it
from show_employee import show_employee
from sum_and_sub import sum_and_sub
from process_list import process_list, process_list_gen
from my_sum import my_sum
from my_sum_argv import main
from files_sort import files_sort
from file_search import file_search
from email_validation import fun, filter_mail
from fibonacci import fibonacci, cube
from average_scores import compute_average_scores
from plane_angle import Point, plane_angle
from phone_number import sort_phone
from people_sort import name_format
from complex_numbers import Complex
from circle_square_mk import circle_square_mk
from log_decorator import function_logger


@pytest.mark.parametrize('func', [fact_rec, fact_it])
@pytest.mark.parametrize('n', [1, 2, 5, 10, 100, 1000, 100000])
def test_fact(func, n):
    assert func(n) == math.prod(range(1, n + 1))


@pytest.mark.parametrize('args, expected', [
    (('Иванов Иван Иванович', 30000), 'Иванов Иван Иванович: 30000 ₽'),
    (('Анна',), 'Анна: 100000 ₽'),
    (('Пётр', 0), 'Пётр: 0 ₽'),
    (('Ольга', 12345.5), 'Ольга: 12345.5 ₽'),
])
def test_employee(args, expected):
    assert show_employee(*args) == expected


@pytest.mark.parametrize('a, b, expected', [
    (2, 3, (5, -1)), (-3, -2, (-5, -1)), (0, 0, (0, 0)),
    (1.5, 0.25, (1.75, 1.25)), (4, -4, (0, 8)),
])
def test_sum_sub(a, b, expected):
    assert sum_and_sub(a, b) == expected


@pytest.mark.parametrize('arr, expected', [
    ([2], [4]), ([3], [27]), ([0], [0]), ([-2, -3], [4, -27]),
    ([1, 2, 3, 4], [1, 4, 27, 16]),
    (list(range(1000)), [n ** (2 + n % 2) for n in range(1000)]),
])
def test_process_list(arr, expected):
    assert process_list(arr) == expected
    assert list(process_list_gen(arr)) == expected


@pytest.mark.parametrize('args, expected', [
    ((), 0), ((5,), 5), ((1, 2, 3), 6), ((-1, 1), 0),
    ((1.5, 2.25, -0.75), 3),
])
def test_my_sum(args, expected):
    assert my_sum(*args) == expected


@pytest.mark.parametrize('args, expected', [
    (['1', '2', '3', '4', '5'], '15'), (['-3', '2'], '-1'),
    (['1.5', '2.25'], '3.75'), ([], '0'),
])
def test_sum_argv(args, expected, capsys):
    main(args)
    assert capsys.readouterr().out.strip() == expected


def test_sum_argv_cli():
    script = Path(__file__).with_name('my_sum_argv.py')
    result = subprocess.run([sys.executable, str(script), '1', '2', '3'],
                            capture_output=True, text=True, check=True)
    assert result.stdout.strip() == '6'


@pytest.mark.parametrize('names, expected', [
    (['b.txt', 'a.py', 'b.py', 'a.txt'], ['a.py', 'b.py', 'a.txt', 'b.txt']),
    (['z', 'a.txt', 'a'], ['a', 'z', 'a.txt']),
    (['c.py'], ['c.py']), ([], []),
])
def test_files_sort(tmp_path, names, expected):
    for name in names:
        (tmp_path / name).touch()
    (tmp_path / 'folder.py').mkdir()
    assert files_sort(tmp_path) == expected


@pytest.mark.parametrize('content, expected', [
    ('1\n2\n3\n4\n5\n6\n', '1\n2\n3\n4\n5\n'),
    ('one\ntwo', 'one\ntwo'), ('', ''), ('строка\n', 'строка\n'),
])
def test_file_search(tmp_path, content, expected):
    nested = tmp_path / 'one' / 'two'
    nested.mkdir(parents=True)
    (nested / 'target.txt').write_text(content, encoding='utf-8')
    assert file_search('target.txt', tmp_path) == expected


def test_file_not_found(tmp_path):
    assert file_search('absent.txt', tmp_path) == 'Файл absent.txt не найден'


@pytest.mark.parametrize('email, expected', [
    ('lara@mospolytech.ru', True), ('brian-23@a1.com', True),
    ('britts_54@A.R', True), ('1@2.xyz', True), ('a.b@site.ru', False),
    ('a@web-site.ru', False), ('a@site.info', False), ('a@site.1', False),
    ('@site.ru', False), ('a@.ru', False), ('a@site.', False),
    ('я@site.ru', False), ('a@site.ru\n', False), ('a@@site.ru', False),
])
def test_email(email, expected):
    assert fun(email) is expected


def test_filter_mail():
    assert sorted(filter_mail(['z@a.ru', 'bad', 'a@a.ru'])) == ['a@a.ru', 'z@a.ru']


@pytest.mark.parametrize('n, expected', [
    (1, [0]), (2, [0, 1]), (3, [0, 1, 1]),
    (5, [0, 1, 1, 8, 27]), (8, [0, 1, 1, 8, 27, 125, 512, 2197]),
    (15, [0, 1, 1, 8, 27, 125, 512, 2197, 9261, 39304, 166375, 704969, 2985984, 12649337, 53582633]),
])
def test_fibonacci(n, expected):
    assert list(map(cube, fibonacci(n))) == expected


@pytest.mark.parametrize('scores, expected', [
    ([(89, 90, 78, 93, 80), (90, 91, 85, 88, 86), (91, 92, 83, 89, 90.5)],
     (90, 91, 82, 90, 85.5)),
    ([(0, 100)], (0, 100)), ([(0,), (100,)], (50,)),
    ([(1, 3), (2, 4)], (1.5, 3.5)),
])
def test_average(scores, expected):
    assert compute_average_scores(scores) == pytest.approx(expected)


@pytest.mark.parametrize('d, expected', [
    ((1, 1, 0), 0), ((1, 0, 1), 90), ((1, -1, 0), 180),
    ((1, 1, 1), 45), ((1, -1, 1), 135),
])
def test_plane_angle(d, expected):
    points = [Point(0, 1, 0), Point(0, 0, 0), Point(1, 0, 0), Point(*d)]
    assert plane_angle(*points) == pytest.approx(expected)


@pytest.mark.parametrize('number', ['07895462130', '87895462130', '+77895462130', '7895462130'])
def test_phone_prefixes(number):
    assert sort_phone([number]) == ['+7 (789) 546-21-30']


def test_phone_order():
    assert sort_phone(['07895462130', '89875641230', '9195969878']) == [
        '+7 (789) 546-21-30', '+7 (919) 596-98-78', '+7 (987) 564-12-30']


@pytest.mark.parametrize('people, expected', [
    ([['Mike', 'Thomson', '20', 'M'], ['Robert', 'Bustle', '32', 'M'],
      ['Andria', 'Bustle', '30', 'F']], ['Mr. Mike Thomson', 'Ms. Andria Bustle', 'Mr. Robert Bustle']),
    ([['A', 'B', '10', 'F'], ['C', 'D', '2', 'M']], ['Mr. C D', 'Ms. A B']),
    ([['Z', 'B', '10', 'F'], ['A', 'D', '10', 'M']], ['Ms. Z B', 'Mr. A D']),
    ([['Mary', 'George', '30', 'F']], ['Ms. Mary George']),
])
def test_people(people, expected):
    assert name_format(people) == expected


@pytest.mark.parametrize('a, b', [((2, 1), (5, 6)), ((0, 3), (2, 0)), ((-3, 4), (0, -2)),
                                  ((0, 0), (1, 1)), ((1, -1), (-1, 1))])
def test_complex(a, b):
    x, y = Complex(*a), Complex(*b)
    u, v = complex(*a), complex(*b)
    for result, expected in [(x+y, u+v), (x-y, u-v), (x*y, u*v), (x/y, u/v), (x.mod(), abs(u))]:
        assert complex(result.real, result.imaginary) == pytest.approx(expected)


@pytest.mark.parametrize('a, expected', [
    ((2, 1), '2.00+1.00i'), ((0, -1), '0.00-1.00i'),
    ((3, 0), '3.00+0.00i'), ((-2, -5), '-2.00-5.00i'),
])
def test_complex_format(a, expected):
    assert str(Complex(*a)) == expected


@pytest.mark.parametrize('radius, n', [(0, 100), (1, 10000), (2, 20000), (5, 50000)])
def test_circle(radius, n):
    random.seed(42)
    assert circle_square_mk(radius, n) == pytest.approx(math.pi * radius ** 2, rel=0.05, abs=1e-8)


def test_logger(tmp_path):
    path = tmp_path / 'test.log'

    @function_logger(path)
    def greeting(name, suffix='!'):
        return f'Hello, {name}{suffix}'

    assert greeting('John') == 'Hello, John!'
    assert greeting('Mary', suffix='?') == 'Hello, Mary?'
    log = path.read_text(encoding='utf-8')
    assert log.count('greeting\n') == 2
    assert "('John',)" in log
    assert "{'suffix': '?'}" in log
    assert 'Hello, Mary?' in log


def test_logger_none(tmp_path):
    path = tmp_path / 'log.txt'

    @function_logger(path)
    def noop():
        pass

    assert noop() is None
    assert path.read_text(encoding='utf-8').splitlines()[2] == '-'

