my $old = <<'OLD';
        if ($this->checklist->teacheredit == CHECKLIST_MARKING_TEACHER) {
            return false;
        }
        if ($item->is_heading()
OLD
chop $old;
my $new = <<'NEW';
        if ($item->is_heading()
NEW
chop $new;
s/\Q$old\E/$new/ or die "W01 did not match";
