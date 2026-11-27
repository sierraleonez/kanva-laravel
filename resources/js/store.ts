import { useCallback, useEffect, useState } from 'react';
import { Board, Priority } from './types';

export interface BoardInput {
  name: string;
  description: string;
  color: string;
  withDefaultColumns?: boolean;
}

export interface ColumnInput {
  title: string;
  color: string;
}

export interface TicketInput {
  title: string;
  description: string;
  priority: Priority;
  tags: string[];
  dueDate: string;
}

async function apiRequest<T>(url: string, options: RequestInit = {}): Promise<T> {
  const response = await fetch(url, {
    ...options,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...(options.headers ?? {}),
    },
  });

  if (!response.ok) {
    let message = `Request failed (${response.status})`;
    try {
      const payload = (await response.json()) as { message?: string };
      if (payload.message) message = payload.message;
    } catch {
      // keep fallback message
    }
    throw new Error(message);
  }

  if (response.status === 204) {
    return undefined as T;
  }

  return (await response.json()) as T;
}

export function useProjectStore() {
  const [boards, setBoards] = useState<Board[]>([]);
  const [activeBoardId, setActiveBoardId] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const loadBoards = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const data = await apiRequest<{ boards: Board[] }>('/api/boards');
      setBoards(data.boards);
      setActiveBoardId((prev) => {
        if (prev && data.boards.some((b) => b.id === prev)) {
          return prev;
        }
        return data.boards[0]?.id ?? null;
      });
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Failed to load boards.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    void loadBoards();
  }, [loadBoards]);

  const replaceBoard = useCallback((updated: Board) => {
    setBoards((prev) => prev.map((b) => (b.id === updated.id ? updated : b)));
  }, []);

  const runMutation = useCallback(async (action: () => Promise<void>) => {
    setError(null);
    try {
      await action();
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Operation failed.');
    }
  }, []);

  const activeBoard =
    boards.find((b) => b.id === activeBoardId) ?? boards[0] ?? null;

  const selectBoard = useCallback((boardId: string) => {
    setActiveBoardId(boardId);
  }, []);

  const clearError = useCallback(() => setError(null), []);

  // --- Board CRUD ---
  const createBoard = useCallback(
    (input: BoardInput) => {
      void runMutation(async () => {
        const data = await apiRequest<{ board: Board }>('/api/boards', {
          method: 'POST',
          body: JSON.stringify(input),
        });
        setBoards((prev) => [...prev, data.board]);
        setActiveBoardId(data.board.id);
      });
    },
    [runMutation]
  );

  const updateBoard = useCallback(
    (
      boardId: string,
      updates: Pick<BoardInput, 'name' | 'description' | 'color'>
    ) => {
      void runMutation(async () => {
        const data = await apiRequest<{ board: Board }>(
          `/api/boards/${boardId}`,
          {
            method: 'PUT',
            body: JSON.stringify(updates),
          }
        );
        replaceBoard(data.board);
      });
    },
    [replaceBoard, runMutation]
  );

  const deleteBoard = useCallback(
    (boardId: string) => {
      void runMutation(async () => {
        await apiRequest<void>(`/api/boards/${boardId}`, {
          method: 'DELETE',
        });
        setBoards((prev) => {
          const remaining = prev.filter((b) => b.id !== boardId);
          setActiveBoardId((curr) =>
            curr === boardId ? remaining[0]?.id ?? null : curr
          );
          return remaining;
        });
      });
    },
    [runMutation]
  );

  // --- Column CRUD ---
  const createColumn = useCallback(
    (boardId: string, input: ColumnInput) => {
      void runMutation(async () => {
        const data = await apiRequest<{ board: Board }>(
          `/api/boards/${boardId}/columns`,
          {
            method: 'POST',
            body: JSON.stringify(input),
          }
        );
        replaceBoard(data.board);
      });
    },
    [replaceBoard, runMutation]
  );

  const updateColumn = useCallback(
    (boardId: string, columnId: string, updates: ColumnInput) => {
      void runMutation(async () => {
        const data = await apiRequest<{ board: Board }>(
          `/api/boards/${boardId}/columns/${columnId}`,
          {
            method: 'PUT',
            body: JSON.stringify(updates),
          }
        );
        replaceBoard(data.board);
      });
    },
    [replaceBoard, runMutation]
  );

  const deleteColumn = useCallback(
    (boardId: string, columnId: string) => {
      void runMutation(async () => {
        const data = await apiRequest<{ board: Board }>(
          `/api/boards/${boardId}/columns/${columnId}`,
          {
            method: 'DELETE',
          }
        );
        replaceBoard(data.board);
      });
    },
    [replaceBoard, runMutation]
  );

  const moveColumn = useCallback(
    (boardId: string, columnId: string, direction: 'left' | 'right') => {
      void runMutation(async () => {
        const data = await apiRequest<{ board: Board }>(
          `/api/boards/${boardId}/columns/${columnId}/move`,
          {
            method: 'PATCH',
            body: JSON.stringify({ direction }),
          }
        );
        replaceBoard(data.board);
      });
    },
    [replaceBoard, runMutation]
  );

  // --- Ticket CRUD ---
  const createTicket = useCallback(
    (boardId: string, columnId: string, input: TicketInput) => {
      void runMutation(async () => {
        const data = await apiRequest<{ board: Board }>(
          `/api/boards/${boardId}/columns/${columnId}/tickets`,
          {
            method: 'POST',
            body: JSON.stringify(input),
          }
        );
        replaceBoard(data.board);
      });
    },
    [replaceBoard, runMutation]
  );

  const updateTicket = useCallback(
    (
      boardId: string,
      _fromColumnId: string,
      ticketId: string,
      updates: TicketInput,
      targetColumnId?: string
    ) => {
      void runMutation(async () => {
        const data = await apiRequest<{ board: Board }>(
          `/api/boards/${boardId}/tickets/${ticketId}`,
          {
            method: 'PUT',
            body: JSON.stringify({
              ...updates,
              ...(targetColumnId ? { columnId: Number(targetColumnId) } : {}),
            }),
          }
        );
        replaceBoard(data.board);
      });
    },
    [replaceBoard, runMutation]
  );

  const deleteTicket = useCallback(
    (boardId: string, _columnId: string, ticketId: string) => {
      void runMutation(async () => {
        const data = await apiRequest<{ board: Board }>(
          `/api/boards/${boardId}/tickets/${ticketId}`,
          {
            method: 'DELETE',
          }
        );
        replaceBoard(data.board);
      });
    },
    [replaceBoard, runMutation]
  );

  const moveTicket = useCallback(
    (
      boardId: string,
      _sourceColumnId: string,
      ticketId: string,
      targetColumnId: string,
      targetIndex?: number
    ) => {
      void runMutation(async () => {
        const data = await apiRequest<{ board: Board }>(
          `/api/boards/${boardId}/tickets/${ticketId}/move`,
          {
            method: 'PATCH',
            body: JSON.stringify({
              targetColumnId: Number(targetColumnId),
              ...(targetIndex !== undefined ? { targetIndex } : {}),
            }),
          }
        );
        replaceBoard(data.board);
      });
    },
    [replaceBoard, runMutation]
  );

  return {
    boards,
    activeBoard,
    loading,
    error,
    clearError,
    selectBoard,
    createBoard,
    updateBoard,
    deleteBoard,
    createColumn,
    updateColumn,
    deleteColumn,
    moveColumn,
    createTicket,
    updateTicket,
    deleteTicket,
    moveTicket,
  };
}
