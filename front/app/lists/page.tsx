'use client';

import { useState } from 'react';
import {
  Container, Typography, Box, Button, Card, CardContent, CardActionArea,
  Grid, Dialog, DialogTitle, DialogContent, DialogActions, TextField,
  FormControl, InputLabel, Select, MenuItem, Chip, IconButton, Stack,
  CircularProgress, alpha,
} from '@mui/material';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { sortedListApi } from '@/api/client';
import toast from 'react-hot-toast';
import { useRouter } from 'next/navigation';
import AddIcon from '@mui/icons-material/Add';
import DeleteOutlineIcon from '@mui/icons-material/DeleteOutline';
import FormatListNumberedIcon from '@mui/icons-material/FormatListNumbered';
import AbcIcon from '@mui/icons-material/Abc';
import TagIcon from '@mui/icons-material/Tag';
import SortIcon from '@mui/icons-material/Sort';

export default function ListsPage() {
  const [open, setOpen] = useState(false);
  const [name, setName] = useState('');
  const [valueType, setValueType] = useState<'int' | 'string'>('int');
  const queryClient = useQueryClient();
  const router = useRouter();

  const { data: lists = [], isLoading } = useQuery({
    queryKey: ['lists'],
    queryFn: sortedListApi.getAll,
  });

  const createMutation = useMutation({
    mutationFn: () => sortedListApi.create(name, valueType),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['lists'] });
      toast.success('List created');
      setOpen(false);
      setName('');
    },
    onError: (err: any) => toast.error(err.response?.data?.error || 'Failed to create'),
  });

  const deleteMutation = useMutation({
    mutationFn: (n: string) => sortedListApi.deleteList(n),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['lists'] });
      toast.success('List deleted');
    },
  });

  const handleDelete = (e: React.MouseEvent, listName: string) => {
    e.stopPropagation();
    if (confirm(`Delete "${listName}"?`)) {
      deleteMutation.mutate(listName);
    }
  };

  return (
    <Box sx={{ minHeight: '100vh' }}>
      {/* Header */}
      <Box sx={{
        background: 'linear-gradient(135deg, #6C5CE7 0%, #A29BFE 100%)',
        color: '#fff',
        py: 6,
        px: 3,
        mb: 5,
      }}>
        <Container maxWidth="lg">
          <Stack direction="row" alignItems="center" spacing={2} sx={{ mb: 1 }}>
            <SortIcon sx={{ fontSize: 36 }} />
            <Typography variant="h4" sx={{ color: '#fff' }}>
              Sorted Linked Lists
            </Typography>
          </Stack>
          <Typography variant="body1" sx={{ opacity: 0.85, maxWidth: 600 }}>
            Create and manage type-safe sorted linked lists. Each list maintains elements
            in ascending order - choose between integer or string values.
          </Typography>
        </Container>
      </Box>

      <Container maxWidth="lg">
        {/* Action bar */}
        <Box sx={{ mb: 4, display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
          <Typography variant="h6" color="text.secondary">
            {isLoading ? 'Loading...' : `${lists.length} list${lists.length !== 1 ? 's' : ''}`}
          </Typography>
          <Button variant="contained" size="large" startIcon={<AddIcon />} onClick={() => setOpen(true)}>
            New List
          </Button>
        </Box>

        {/* Loading */}
        {isLoading && (
          <Box sx={{ textAlign: 'center', py: 8 }}>
            <CircularProgress />
          </Box>
        )}

        {/* Empty state */}
        {!isLoading && lists.length === 0 && (
          <Card sx={{ textAlign: 'center', py: 8, px: 4, border: '2px dashed', borderColor: 'divider', boxShadow: 'none', background: 'transparent' }}>
            <SortIcon sx={{ fontSize: 64, color: 'text.disabled', mb: 2 }} />
            <Typography variant="h5" gutterBottom>No lists yet</Typography>
            <Typography color="text.secondary" sx={{ mb: 3 }}>
              Create your first sorted linked list to get started.
            </Typography>
            <Button variant="contained" startIcon={<AddIcon />} onClick={() => setOpen(true)}>
              Create Your First List
            </Button>
          </Card>
        )}

        {/* List grid */}
        <Grid container spacing={3}>
          {lists.map((list) => (
            <Grid size={{ xs: 12, sm: 6, md: 4 }} key={list.name}>
              <Card sx={{
                position: 'relative',
                '&:hover': { boxShadow: '0 10px 30px rgba(0,0,0,0.08)', transform: 'translateY(-2px)' },
              }}>
                <CardActionArea onClick={() => router.push(`/lists/${list.name}`)} sx={{ p: 0 }}>
                  <CardContent sx={{ p: 3 }}>
                    {/* Type indicator bar */}
                    <Box sx={{
                      width: 40, height: 40, borderRadius: 2, mb: 2,
                      display: 'flex', alignItems: 'center', justifyContent: 'center',
                      background: list.valueType === 'int'
                        ? (t) => alpha(t.palette.primary.main, 0.1)
                        : (t) => alpha(t.palette.secondary.main, 0.1),
                      color: list.valueType === 'int' ? 'primary.main' : 'secondary.dark',
                    }}>
                      {list.valueType === 'int' ? <TagIcon /> : <AbcIcon />}
                    </Box>

                    <Typography variant="h5" gutterBottom sx={{ fontWeight: 600 }}>
                      {list.name}
                    </Typography>

                    <Stack direction="row" spacing={1}>
                      <Chip
                        label={list.valueType === 'int' ? 'Integer' : 'String'}
                        size="small"
                        color={list.valueType === 'int' ? 'primary' : 'secondary'}
                        variant="outlined"
                        icon={list.valueType === 'int' ? <FormatListNumberedIcon /> : <AbcIcon />}
                      />
                      <Chip
                        label={`${list.itemCount} item${list.itemCount !== 1 ? 's' : ''}`}
                        size="small"
                        variant="outlined"
                      />
                    </Stack>
                  </CardContent>
                </CardActionArea>

                {/* Delete button */}
                <IconButton
                  size="small"
                  onClick={(e) => handleDelete(e, list.name)}
                  sx={{
                    position: 'absolute', top: 12, right: 12,
                    opacity: 0.4, '&:hover': { opacity: 1, color: 'error.main' },
                  }}
                >
                  <DeleteOutlineIcon fontSize="small" />
                </IconButton>
              </Card>
            </Grid>
          ))}
        </Grid>
      </Container>

      {/* Create dialog */}
      <Dialog open={open} onClose={() => setOpen(false)} maxWidth="sm" fullWidth>
        <DialogTitle sx={{ pb: 1 }}>
          <Typography variant="h5" component="span" sx={{ display: 'block' }}>Create New List</Typography>
          <Typography variant="body2" color="text.secondary">
            Choose a name and value type for your sorted linked list.
          </Typography>
        </DialogTitle>
        <DialogContent>
          <Box sx={{ pt: 2, display: 'flex', flexDirection: 'column', gap: 2.5 }}>
            <TextField
              autoFocus
              label="List Name"
              placeholder="e.g. scores, cities, priorities..."
              fullWidth
              value={name}
              onChange={(e) => setName(e.target.value)}
              onKeyDown={(e) => e.key === 'Enter' && name.trim() && createMutation.mutate()}
            />
            <FormControl fullWidth>
              <InputLabel>Value Type</InputLabel>
              <Select
                value={valueType}
                label="Value Type"
                onChange={(e) => setValueType(e.target.value as 'int' | 'string')}
              >
                <MenuItem value="int">
                  <Stack direction="row" spacing={1} alignItems="center">
                    <FormatListNumberedIcon fontSize="small" color="primary" />
                    <Box>
                      <Typography>Integer</Typography>
                      <Typography variant="caption" color="text.secondary">Sorted numerically</Typography>
                    </Box>
                  </Stack>
                </MenuItem>
                <MenuItem value="string">
                  <Stack direction="row" spacing={1} alignItems="center">
                    <AbcIcon fontSize="small" color="secondary" />
                    <Box>
                      <Typography>String</Typography>
                      <Typography variant="caption" color="text.secondary">Sorted alphabetically</Typography>
                    </Box>
                  </Stack>
                </MenuItem>
              </Select>
            </FormControl>
          </Box>
        </DialogContent>
        <DialogActions sx={{ px: 3, pb: 3 }}>
          <Button onClick={() => setOpen(false)} sx={{ color: 'text.secondary' }}>Cancel</Button>
          <Button
            onClick={() => createMutation.mutate()}
            variant="contained"
            disabled={!name.trim() || createMutation.isPending}
            startIcon={createMutation.isPending ? <CircularProgress size={16} color="inherit" /> : <AddIcon />}
          >
            {createMutation.isPending ? 'Creating...' : 'Create List'}
          </Button>
        </DialogActions>
      </Dialog>
    </Box>
  );
}
