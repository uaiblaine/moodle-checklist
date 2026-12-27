my $old = <<'OLD';
                if (!$item->is_shown($this->groupings)) {
                    continue; // The student does not have this item.
                }

                if ($teachermarklocked
OLD
chop $old;
my $new = <<'NEW';
                if ($teachermarklocked
NEW
chop $new;
s/\Q$old\E/$new/ or die "T03 did not match";
