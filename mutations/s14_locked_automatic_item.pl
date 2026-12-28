my $old = <<'OLD';

                || ($this->checklist->autoupdate == CHECKLIST_AUTOUPDATE_YES && $this->is_automatic($item)),
OLD
chop $old;
my $new = <<'NEW';
,
NEW
chop $new;
s/\Q$old\E/$new/ or die "S14 did not match";
