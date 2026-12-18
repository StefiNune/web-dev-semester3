from datetime import datetime
from functools import wraps
from time import perf_counter


def function_logger(path):
    def decorator(function):
        @wraps(function)
        def wrapper(*args, **kwargs):
            start = datetime.now()
            timer = perf_counter()
            result = None
            try:
                result = function(*args, **kwargs)
                return result
            finally:
                duration = perf_counter() - timer
                end = datetime.now()
                lines = [function.__name__, start.strftime('%Y-%m-%d %H:%M:%S')]
                if args:
                    lines.append(str(args))
                if kwargs:
                    lines.append(str(kwargs))
                lines.extend([str(result) if result is not None else '-',
                              end.strftime('%Y-%m-%d %H:%M:%S'),
                              f'{duration:.9f}'])
                with open(path, 'a', encoding='utf-8') as file:
                    file.write('\n'.join(lines) + '\n')
        return wrapper
    return decorator

