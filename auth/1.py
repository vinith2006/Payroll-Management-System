import collections

# A large number to represent infinity
INF = float('inf')
min_total_towns = INF
adj = collections.defaultdict(list)
N, M = 0, 0
start1, start2, outpost = 0, 0, 0

def bfs_for_scout2(start_node, scout1_path):
    """
    Finds the shortest path for the second scout using BFS, avoiding forbidden towns.

    Args:
        start_node: The starting town for the second scout.
        scout1_path: A list of towns in the first scout's path.

    Returns:
        The length of the shortest path, or -1 if no path exists.
    """
    # Create a set of forbidden towns from scout1's path for O(1) lookups
    forbidden = {node for node in scout1_path if node != outpost}

    if start_node in forbidden:
        return -1

    # Queue for BFS stores tuples of (current_town, path_length)
    q = collections.deque([(start_node, 1)])
    visited = {start_node}

    while q:
        u, length = q.popleft()

        if u == outpost:
            return length

        for v in adj[u]:
            if v not in visited and v not in forbidden:
                visited.add(v)
                q.append((v, length + 1))

    return -1 # No path was found

def dfs_for_scout1(u, path, visited):
    """
    Finds all simple paths for the first scout using DFS. For each path,
    it triggers a BFS for the second scout to find the overall minimum.
    
    Args:
        u: The current town in the DFS traversal.
        path: The current path being built.
        visited: A set of visited towns in the current path.
    """
    global min_total_towns
    
    visited.add(u)
    path.append(u)

    if u == outpost:
        # A path for scout 1 is found; find the shortest for scout 2
        scout2_path_len = bfs_for_scout2(start2, path)

        if scout2_path_len != -1:
            # Calculate total unique towns and update the global minimum
            current_total = len(path) + scout2_path_len - 1
            min_total_towns = min(min_total_towns, current_total)
    else:
        # Continue the search
        for v in adj[u]:
            # Path must be simple and must not visit the other scout's start
            if v not in visited and v != start2:
                dfs_for_scout1(v, path, visited)

    # Backtrack to explore other possibilities
    path.pop()
    visited.remove(u)

def main():
    """
    Main function to read input, run the search, and print the result.
    """
    global N, M, start1, start2, outpost

    # Read graph size and number of roads
    N, M = map(int, input().split())

    # Read roads and build the adjacency list
    for _ in range(M):
        u, v = map(int, input().split())
        adj[u].append(v)
        adj[v].append(u)

    # Read start towns and outpost
    start1, start2 = map(int, input().split())
    outpost = int(input())

    # Initial path and visited set for the DFS
    path = []
    visited = set()
    
    # Start the combined search process
    dfs_for_scout1(start1, path, visited)

    if min_total_towns == INF:
        print("Impossible")
    else:
        print(min_total_towns)

if __name__ == "__main__":
    main()